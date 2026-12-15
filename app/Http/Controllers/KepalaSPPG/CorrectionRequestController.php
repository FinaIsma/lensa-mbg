<?php

namespace App\Http\Controllers\KepalaSPPG;

use App\Http\Controllers\Controller;
use App\Models\AuditTrail;
use App\Models\CorrectionRequest;
use App\Models\Purchase;
use App\Models\Receiving;
use App\Models\ReceivingItem;
use App\Models\Sppg;
use App\Models\Staff;
use App\Models\StockMovement;
use App\Models\WasteSurplusRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class CorrectionRequestController extends Controller
{
    /**
     * Tampilkan daftar pengajuan koreksi khusus untuk staff dari SPPG yang dipimpin.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $sppg = $user->sppg ?? Sppg::where('id_user', $user->id_user)->first();
        $idSppg = $sppg?->id_sppg;

        [$dari, $sampai] = $this->rentangTanggal($request);

        // Jika user Kepala SPPG belum tertaut ke SPPG
        if (! $idSppg) {
            $emptyPaginator = new LengthAwarePaginator([], 0, 7, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);

            return view('KepalaSPPG.correction-request', [
                'rows' => $emptyPaginator,
                'totalCount' => 0,
                'pendingCount' => 0,
                'approvedCount' => 0,
                'rejectedCount' => 0,
                'staffList' => collect(),
                'daftarJenisData' => CorrectionRequest::daftarJenisData(),
                'dari' => $dari,
                'sampai' => $sampai,
                'sppg' => null,
            ]);
        }

        // Query dibatasi ketat HANYA untuk SPPG yang dipimpin oleh Kepala SPPG yang login
        $baseQuery = CorrectionRequest::where('id_sppg', $idSppg);

        // Dynamic counts untuk 4 stat card di atas (hanya staff di SPPG ini)
        $totalCount = (clone $baseQuery)->count();
        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $approvedCount = (clone $baseQuery)->whereIn('status', ['approved', 'applied'])->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'rejected')->count();

        // Query data tabel dengan relasi dan filter
        $query = (clone $baseQuery)->with(['sppg.user', 'requester', 'reviewer', 'evidences'])
            ->cari($request->query('q'))
            ->jenisData($request->query('jenis_data'))
            ->statusFilter($request->query('status'))
            ->rentang($dari, $sampai);

        // Filter spesifik staff pemohon (jika dipilih di dropdown filter)
        if ($request->filled('staff')) {
            $query->where('requested_by', $request->query('staff'));
        }

        $query->orderBy('requested_at', 'desc')->orderBy('id', 'desc');

        // Paginate 7 baris per halaman
        $rows = $query->paginate(7)->withQueryString();

        CorrectionRequest::lengkapiKodeTarget($rows->getCollection());

        // Ambil daftar staff yang bertugas di SPPG ini untuk opsi dropdown filter
        $staffList = Staff::where('id_sppg', $idSppg)->orderBy('nama', 'asc')->get();
        $daftarJenisData = CorrectionRequest::daftarJenisData();

        return view('KepalaSPPG.correction-request', [
            'rows' => $rows,
            'totalCount' => $totalCount,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'staffList' => $staffList,
            'daftarJenisData' => $daftarJenisData,
            'dari' => $dari,
            'sampai' => $sampai,
            'sppg' => $sppg,
        ]);
    }

    /**
     * Setujui pengajuan koreksi (hanya boleh jika berasal dari staff di SPPG kepala ini).
     */
    public function approve(Request $request, $id): RedirectResponse
    {
        $user = Auth::user();
        $sppg = $user->sppg ?? Sppg::where('id_user', $user->id_user)->first();
        $idSppg = $sppg?->id_sppg;

        $koreksi = CorrectionRequest::findOrFail($id);

        // Otorisasi: Hanya kepala dari SPPG terkait yang berhak menyetujui
        if (! $idSppg || (int) $koreksi->id_sppg !== (int) $idSppg) {
            abort(403, 'Akses ditolak: Anda hanya berwenang menyetujui pengajuan koreksi dari staff SPPG Anda sendiri.');
        }

        if ($koreksi->status !== 'pending') {
            return redirect()->back()->with('info', "Pengajuan koreksi {$koreksi->kode_pengajuan} sudah diproses sebelumnya.");
        }

        try {
            $applied = DB::transaction(function () use ($request, $user, $koreksi) {
                $applied = $this->applyCorrection($koreksi);

                $koreksi->update([
                    'status' => $applied ? 'applied' : 'approved',
                    'reviewed_by' => $user->id_user,
                    'reviewed_at' => now(),
                    'applied_at' => $applied ? now() : null,
                    'review_note' => $request->input('note', 'Pengajuan koreksi disetujui.'),
                ]);

                AuditTrail::catatKoreksi('correction_approve', $koreksi);

                if ($applied) {
                    AuditTrail::catatKoreksi('correction_apply', $koreksi);
                }

                return $applied;
            });
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $msg = $applied
            ? "Pengajuan koreksi {$koreksi->kode_pengajuan} berhasil disetujui dan perubahan telah diterapkan."
            : "Pengajuan koreksi {$koreksi->kode_pengajuan} berhasil disetujui.";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Terapkan perubahan data yang disetujui ke tabel target beserta mutasi stok terkait.
     */
    private function applyCorrection(CorrectionRequest $koreksi): bool
    {
        if ($koreksi->target_table === 'receiving_items') {
            return $this->applyReceivingItemCorrection($koreksi);
        }

        if ($koreksi->target_table === 'receivings') {
            $receiving = Receiving::with('items.lot')->find($koreksi->target_id);
            if (! $receiving || $koreksi->field_name !== 'received_at') {
                return false;
            }

            $newDt = Carbon::parse((string) $koreksi->new_value);
            $receiving->update(['received_at' => $newDt]);

            foreach ($receiving->items as $item) {
                if ($item->lot) {
                    $item->lot->update(['received_date' => $newDt->toDateString()]);
                }
            }

            return true;
        }

        if ($koreksi->target_table === 'waste_surplus_records'
            && $koreksi->field_name === 'status'
            && $koreksi->new_value === 'voided'
        ) {
            $record = WasteSurplusRecord::with('lot')->find($koreksi->target_id);
            if (! $record) {
                return false;
            }

            $record->update(['status' => 'voided']);

            if ($record->record_type === 'MATERIAL_DISPOSAL' && $record->lot) {
                $lot = $record->lot;
                $newCurrent = (float) $lot->current_qty + (float) $record->qty;
                $lot->update([
                    'current_qty' => $newCurrent,
                    'status' => $newCurrent > 0 ? 'available' : 'depleted',
                ]);

                $staffId = $koreksi->requested_by ?: Staff::where('id_sppg', $koreksi->id_sppg)->value('id');
                if ($staffId) {
                    StockMovement::create([
                        'material_lot_id' => $lot->id,
                        'created_by' => $staffId,
                        'movement_type' => 'VOID_REVERSAL',
                        'direction' => 'IN',
                        'qty' => (float) $record->qty,
                        'reference_type' => 'correction_requests',
                        'reference_id' => $koreksi->id,
                        'created_at' => now(),
                    ]);
                }
            }

            return true;
        }

        return false;
    }

    private function applyReceivingItemCorrection(CorrectionRequest $koreksi): bool
    {
        $rItem = ReceivingItem::with(['receiving.purchase.items', 'lot'])->find($koreksi->target_id);
        if (! $rItem) {
            return false;
        }

        $field = $koreksi->field_name;
        $newValue = $koreksi->new_value;

        if ($field === 'qty_received') {
            $oldQty = (float) $rItem->qty_received;
            $newQty = (float) $newValue;
            $delta = $newQty - $oldQty;

            if ($rItem->lot) {
                $lot = $rItem->lot;
                $newCurrent = (float) $lot->current_qty + $delta;
                if ($newCurrent < 0) {
                    throw new RuntimeException('Koreksi tidak dapat disetujui: sisa stok lot tidak mencukupi karena sebagian stok sudah terpakai.');
                }

                $lot->update([
                    'initial_qty' => $newQty,
                    'current_qty' => $newCurrent,
                    'status' => $newCurrent <= 0 ? 'depleted' : 'available',
                ]);

                if (abs($delta) > 0.0001) {
                    $staffId = $koreksi->requested_by ?: Staff::where('id_sppg', $koreksi->id_sppg)->value('id');
                    if ($staffId) {
                        StockMovement::create([
                            'material_lot_id' => $lot->id,
                            'created_by' => $staffId,
                            'movement_type' => $delta > 0 ? 'CORRECTION_IN' : 'CORRECTION_OUT',
                            'direction' => $delta > 0 ? 'IN' : 'OUT',
                            'qty' => abs($delta),
                            'reference_type' => 'correction_requests',
                            'reference_id' => $koreksi->id,
                            'created_at' => now(),
                        ]);
                    }
                }
            }

            $rItem->update(['qty_received' => $newQty]);

            if ($rItem->receiving?->purchase) {
                $this->recalculatePurchaseStatus($rItem->receiving->purchase);
            }

            return true;
        }

        if ($field === 'expiry_date_input') {
            $rItem->update(['expiry_date_input' => $newValue]);
            if ($rItem->lot) {
                $rItem->lot->update(['expiry_date' => $newValue]);
            }

            return true;
        }

        if ($field === 'lot_number_input') {
            $rItem->update(['lot_number_input' => $newValue]);
            if ($rItem->lot) {
                $rItem->lot->update(['lot_number' => $newValue]);
            }

            return true;
        }

        if ($field === 'kondisi_dilaporkan') {
            $rItem->update(['kondisi_dilaporkan' => $newValue]);

            return true;
        }

        return false;
    }

    private function recalculatePurchaseStatus(Purchase $purchase): void
    {
        $items = $purchase->items()->get();
        if ($items->isEmpty()) {
            return;
        }

        $allFulfilled = true;
        $anyReceived = false;

        foreach ($items as $item) {
            $totalReceived = (float) DB::table('receiving_items')
                ->join('receivings', 'receiving_items.receiving_id', '=', 'receivings.id')
                ->where('receiving_items.purchase_item_id', $item->id)
                ->where('receivings.status', 'confirmed')
                ->sum('receiving_items.qty_received');

            if ($totalReceived > 0) {
                $anyReceived = true;
            }
            if ($totalReceived < (float) $item->qty_ordered) {
                $allFulfilled = false;
            }
        }

        $newStatus = $allFulfilled ? 'received' : ($anyReceived ? 'received_partial' : 'ordered');

        if ($newStatus !== $purchase->status) {
            $oldStatus = $purchase->status;
            $purchase->update(['status' => $newStatus]);
            AuditTrail::catat('toggle_status', $purchase, ['status' => $oldStatus], ['status' => $newStatus]);
        }
    }

    /**
     * Tolak pengajuan koreksi (hanya boleh jika berasal dari staff di SPPG kepala ini).
     */
    public function reject(Request $request, $id): RedirectResponse
    {
        $user = Auth::user();
        $sppg = $user->sppg ?? Sppg::where('id_user', $user->id_user)->first();
        $idSppg = $sppg?->id_sppg;

        $koreksi = CorrectionRequest::findOrFail($id);

        // Otorisasi: Hanya kepala dari SPPG terkait yang berhak menolak
        if (! $idSppg || (int) $koreksi->id_sppg !== (int) $idSppg) {
            abort(403, 'Akses ditolak: Anda hanya berwenang menolak pengajuan koreksi dari staff SPPG Anda sendiri.');
        }

        if ($koreksi->status !== 'pending') {
            return redirect()->back()->with('info', "Pengajuan koreksi {$koreksi->kode_pengajuan} sudah diproses sebelumnya.");
        }

        $note = trim((string) $request->input('note'));

        $koreksi->update([
            'status' => 'rejected',
            'reviewed_by' => $user->id_user,
            'reviewed_at' => now(),
            'review_note' => $note ?: 'Pengajuan koreksi ditolak.',
        ]);

        // Catat otomatis ke Audit Trail
        AuditTrail::catatKoreksi('correction_reject', $koreksi);

        return redirect()->back()->with('success', "Pengajuan koreksi {$koreksi->kode_pengajuan} telah ditolak.");
    }

    private function rentangTanggal(Request $request): array
    {
        $dariRaw = $request->query('dari');
        $sampaiRaw = $request->query('sampai');

        $dari = null;
        $sampai = null;

        if ($dariRaw) {
            try {
                $dari = Carbon::parse($dariRaw)->startOfDay()->format('Y-m-d');
            } catch (\Throwable) {
                $dari = null;
            }
        }

        if ($sampaiRaw) {
            try {
                $sampai = Carbon::parse($sampaiRaw)->endOfDay()->format('Y-m-d');
            } catch (\Throwable) {
                $sampai = null;
            }
        }

        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari, $sampai];
    }
}
