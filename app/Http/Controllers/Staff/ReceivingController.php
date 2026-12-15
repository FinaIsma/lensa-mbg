<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditTrail;
use App\Models\CorrectionRequest;
use App\Models\Evidence;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Receiving;
use App\Models\ReceivingItem;
use App\Models\Staff;
use App\Models\StockMovement;
use App\Services\SupabaseStorageService;
use App\Support\Keys;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReceivingController extends Controller
{
    /**
     * Tampilkan daftar penerimaan bahan beserta data modal & filter.
     */
    public function index(Request $request): View
    {
        $idSppg = $this->resolveSppgId();

        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        $query = Receiving::query()
            ->with(['purchase.supplier', 'receiver', 'items.material', 'items.lot', 'evidences'])
            ->where('id_sppg', $idSppg);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('receiving_no', 'ilike', "%{$q}%")
                    ->orWhereHas('purchase', fn ($pq) => $pq->where('purchase_no', 'ilike', "%{$q}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('nama', 'ilike', "%{$q}%"))
                    )
                    ->orWhereHas('receiver', fn ($rq) => $rq->where('nama', 'ilike', "%{$q}%"));
            });
        }

        if ($status !== '' && in_array($status, ['draft', 'confirmed', 'voided'], true)) {
            $query->where('status', $status);
        }

        if ($dateFrom !== '') {
            $query->whereDate('received_at', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('received_at', '<=', $dateTo);
        }

        $receivings = $query->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // 4 Kartu Statistik sesuai tampilan
        $totalPenerimaan = Receiving::where('id_sppg', $idSppg)->count();

        $menungguCek = Receiving::where('id_sppg', $idSppg)
            ->where('status', 'draft')
            ->count();

        $terkonfirmasi = Receiving::where('id_sppg', $idSppg)
            ->where('status', 'confirmed')
            ->count();

        $totalItemMasuk = (int) DB::table('receiving_items')
            ->join('receivings', 'receiving_items.receiving_id', '=', 'receivings.id')
            ->where('receivings.id_sppg', $idSppg)
            ->where('receivings.status', 'confirmed')
            ->count();

        $stats = [
            'total_penerimaan' => $totalPenerimaan,
            'menunggu_cek' => $menungguCek,
            'terkonfirmasi' => $terkonfirmasi,
            'total_item_masuk' => $totalItemMasuk,
        ];

        // Daftar PO yang siap diterima (status 'ordered' atau 'received_partial')
        $receivablePurchases = Purchase::query()
            ->with(['supplier', 'items.material'])
            ->where('id_sppg', $idSppg)
            ->whereIn('status', ['ordered', 'received_partial'])
            ->orderByDesc('purchase_date')
            ->get();

        $selectedPurchaseId = $request->input('purchase_id');
        if ($selectedPurchaseId) {
            $specificPo = Purchase::where('id_sppg', $idSppg)->with(['supplier', 'items.material'])->find($selectedPurchaseId);
            if ($specificPo && ! $receivablePurchases->contains('id', $specificPo->id)) {
                $receivablePurchases->prepend($specificPo);
            }
        }

        $currentStaff = $this->getAuthenticatedStaff();
        $autoReceivingNo = Receiving::generateReceivingNo($idSppg, date('Y-m-d'));
        $defaultReceivedAt = Carbon::now()->format('Y-m-d\TH:i');
        $pendingCorrectionReceivingIds = $this->getPendingCorrectionReceivingIds($idSppg, $receivings->getCollection());

        return view('staff.receivings.index', compact(
            'receivings',
            'stats',
            'receivablePurchases',
            'currentStaff',
            'autoReceivingNo',
            'defaultReceivedAt',
            'q',
            'status',
            'dateFrom',
            'dateTo',
            'selectedPurchaseId',
            'pendingCorrectionReceivingIds'
        ));
    }

    /**
     * Redirect create ke form tambah di index dengan pre-selected purchase_id.
     */
    public function create(Request $request): RedirectResponse
    {
        $params = [];
        if ($request->has('purchase_id')) {
            $params['purchase_id'] = $request->input('purchase_id');
        }

        return redirect()->route('staff.receivings.index', $params);
    }

    /**
     * Ambil item-item dari sebuah Nota Pembelian (PO) yang masih bersisa.
     */
    public function getPurchaseItems(int $id): JsonResponse
    {
        $idSppg = $this->resolveSppgId();

        $purchase = Purchase::query()
            ->with(['supplier', 'items.material'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        $items = $purchase->items->map(function (PurchaseItem $item) {
            $qtyReceivedTotal = $item->qty_received_total;
            $qtyRemaining = max(0, (float) $item->qty_ordered - $qtyReceivedTotal);

            return [
                'purchase_item_id' => $item->id,
                'material_id' => $item->material_id,
                'material_name' => $item->material?->nama ?? 'Bahan Tanpa Nama',
                'satuan' => $item->material?->satuan ?? 'kg',
                'qty_ordered' => (float) $item->qty_ordered,
                'qty_received_total' => $qtyReceivedTotal,
                'qty_remaining' => $qtyRemaining,
                'unit_price' => (float) $item->unit_price,
            ];
        })->filter(function ($item) {
            return $item['qty_remaining'] > 0;
        })->values();

        return response()->json([
            'success' => true,
            'purchase' => [
                'id' => $purchase->id,
                'purchase_no' => $purchase->purchase_no,
                'supplier_name' => $purchase->supplier?->nama ?? '-',
            ],
            'items' => $items,
        ]);
    }

    /**
     * Tampilkan detail penerimaan (View standalone atau JSON untuk drawer).
     */
    public function show(Request $request, int $id): JsonResponse|View
    {
        $idSppg = $this->resolveSppgId();

        $receiving = Receiving::query()
            ->with([
                'purchase.supplier',
                'receiver',
                'items.material',
                'items.purchaseItem',
                'items.lot',
                'evidences',
            ])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        $correctionRequests = $this->getCorrectionRequestsForReceiving($receiving);

        if ($this->wantsJsonResponse($request)) {
            $items = $receiving->items->map(function (ReceivingItem $item, int $index) {
                $lot = $item->lot;
                $qtyRemainingOnPo = max(0, (float) ($item->purchaseItem?->qty_remaining ?? 0));
                $lotUsedQty = $lot ? max(0, (float) $lot->initial_qty - (float) $lot->current_qty) : 0.0;

                return [
                    'id' => $item->id,
                    'no' => $index + 1,
                    'material_name' => $item->material?->nama ?? 'Bahan',
                    'satuan' => $item->material?->satuan ?? 'kg',
                    'qty_ordered' => (float) ($item->purchaseItem?->qty_ordered ?? 0),
                    'qty_received' => (float) $item->qty_received,
                    'qty_max_allowed' => (float) $item->qty_received + $qtyRemainingOnPo,
                    'lot_used_qty' => $lotUsedQty,
                    'expiry_date' => $item->expiry_date_input ? Carbon::parse($item->expiry_date_input)->format('d - m - Y') : '-',
                    'expiry_date_raw' => $item->expiry_date_input ? Carbon::parse($item->expiry_date_input)->format('Y-m-d') : '',
                    'kondisi_fisik' => $item->kondisi_dilaporkan ?: 'Segar, Dingin',
                    'lot_number' => $lot?->lot_number ?? $item->lot_number_input,
                    'lot_number_input' => $item->lot_number_input ?: ($lot?->lot_number ?? ''),
                    'barcode' => $lot?->barcode ?? null,
                    'lot_id' => $lot?->id ?? null,
                ];
            });

            $evidences = $receiving->evidences->map(function (Evidence $ev) {
                return [
                    'id' => $ev->id,
                    'url' => $ev->url,
                    'file_name' => basename($ev->file_path),
                    'description' => $ev->description,
                ];
            });

            $itemNamesById = $receiving->items->mapWithKeys(fn (ReceivingItem $it) => [
                $it->id => $it->material?->nama ?? 'Item #'.$it->id,
            ]);

            $correctionPayload = $correctionRequests->map(function (CorrectionRequest $cr) use ($itemNamesById) {
                $targetLabel = $cr->target_table === 'receiving_items'
                    ? ($itemNamesById[$cr->target_id] ?? 'Item Penerimaan')
                    : 'Dokumen Penerimaan';

                return [
                    'id' => $cr->id,
                    'request_no' => $cr->kode_pengajuan,
                    'target_label' => $targetLabel,
                    'field_label' => $cr->field_label,
                    'old_value' => $cr->tampil_old_value,
                    'new_value' => $cr->tampil_new_value,
                    'reason' => $cr->reason,
                    'status' => $cr->status,
                    'status_label' => $cr->status_label,
                    'status_badge_class' => $cr->status_badge_class,
                    'requester_name' => $cr->requester_name,
                    'reviewer_name' => $cr->reviewer?->nama ?? '-',
                    'review_note' => $cr->review_note,
                    'requested_at' => $cr->requested_at ? $cr->requested_at->format('d-m-Y H:i') : '-',
                    'reviewed_at' => $cr->reviewed_at ? $cr->reviewed_at->format('d-m-Y H:i') : null,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'receiving' => [
                    'id' => $receiving->id,
                    'receiving_no' => $receiving->receiving_no,
                    'purchase_no' => $receiving->purchase?->purchase_no ?? '-',
                    'supplier_name' => $receiving->purchase?->supplier?->nama ?? '-',
                    'received_at' => $receiving->received_at ? $receiving->received_at->format('d-m-Y H:i') : '-',
                    'received_at_raw' => $receiving->received_at ? $receiving->received_at->format('Y-m-d\TH:i') : '',
                    'confirmed_at' => $receiving->confirmed_at ? $receiving->confirmed_at->format('d-m-Y H:i') : '-',
                    'receiver_name' => ($receiving->receiver?->nama ?? 'Staff').' (Staff SPPG)',
                    'status' => $receiving->status,
                    'status_label' => $receiving->status_label,
                    'status_badge_class' => $receiving->status_badge_class,
                    'is_locked' => $receiving->is_locked,
                    'can_edit' => $receiving->canBeEdited(),
                    'can_confirm' => $receiving->canBeConfirmed(),
                    'can_void' => $receiving->canBeVoided(),
                    'can_request_correction' => $receiving->canRequestCorrection(),
                ],
                'items' => $items,
                'evidences' => $evidences,
                'correction_requests' => $correctionPayload,
            ]);
        }

        return view('staff.receivings.show', compact('receiving', 'correctionRequests'));
    }

    /**
     * Simpan Penerimaan Baru (Draft atau Langsung Konfirmasi).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $idSppg = $this->resolveSppgId();
        $staff = $this->getAuthenticatedStaff();

        $action = $request->input('action', 'confirm'); // 'draft' atau 'confirm'
        if (! in_array($action, ['draft', 'confirm'], true)) {
            $action = 'confirm';
        }

        $request->validate([
            'purchase_id' => 'required|integer|exists:purchases,id',
            'received_at' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'required|integer|exists:purchase_items,id',
            'items.*.material_id' => 'required|integer|exists:materials,id',
            'items.*.qty_received' => 'required|numeric|gt:0',
        ]);

        $purchase = Purchase::where('id_sppg', $idSppg)
            ->whereIn('status', ['ordered', 'received_partial'])
            ->findOrFail($request->input('purchase_id'));

        $itemsData = $request->input('items', []);

        // Validasi per-baris item & sisa pesanan
        foreach ($itemsData as $idx => $row) {
            $pItem = PurchaseItem::where('purchase_id', $purchase->id)->findOrFail($row['purchase_item_id']);
            $sisa = $pItem->qty_remaining;

            if ((float) $row['qty_received'] > $sisa) {
                $msg = "Jumlah terima untuk '{$pItem->material?->nama}' melebihi sisa pesanan ({$sisa} {$pItem->material?->satuan}).";
                if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->withInput()->with('error', $msg);
            }

            if ($action === 'confirm') {
                if (empty($row['lot_number_input'])) {
                    $row['lot_number_input'] = 'LOT-'.date('Ymd').'-'.($idx + 1);
                }

                if (empty($row['expiry_date_input'])) {
                    $msg = "Tanggal kedaluwarsa untuk '{$pItem->material?->nama}' wajib diisi saat konfirmasi.";
                    if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }

                    return back()->withInput()->with('error', $msg);
                }

                $expiryDate = Carbon::parse($row['expiry_date_input']);
                $receivedDate = Carbon::parse($request->input('received_at'));
                if ($expiryDate->lt($receivedDate->startOfDay())) {
                    $msg = "Tanggal kedaluwarsa untuk '{$pItem->material?->nama}' harus setelah tanggal terima.";
                    if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }

                    return back()->withInput()->with('error', $msg);
                }
            }
        }

        // Jika langsung konfirmasi, wajib minimal 1 foto bukti kedatangan
        if ($action === 'confirm' && ! $request->hasFile('evidence_files')) {
            $msg = 'Lampirkan minimal satu foto nota atau fisik barang saat melakukan konfirmasi.';
            if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withInput()->with('error', $msg);
        }

        // DB Transaction - Satu transaksi utuh
        $receiving = DB::transaction(function () use ($request, $purchase, $idSppg, $staff, $action, $itemsData) {
            $receivedAt = Carbon::parse($request->input('received_at'));
            $receivingNo = Receiving::generateReceivingNo($idSppg, $receivedAt->toDateString());

            $isConfirmed = ($action === 'confirm');

            $receiving = Receiving::create([
                'purchase_id' => $purchase->id,
                'id_sppg' => $idSppg,
                'received_by' => $staff?->id,
                'receiving_no' => $receivingNo,
                'received_at' => $receivedAt,
                'status' => $isConfirmed ? 'confirmed' : 'draft',
                'is_locked' => $isConfirmed,
                'confirmed_at' => $isConfirmed ? now() : null,
            ]);

            // Simpan foto bukti jika diunggah
            if ($request->hasFile('evidence_files')) {
                foreach ($request->file('evidence_files') as $file) {
                    $path = app(SupabaseStorageService::class)->uploadEvidence($file, 'receivings');
                    Evidence::create([
                        'uploaded_by' => $staff?->id,
                        'evidenceable_type' => 'receivings',
                        'evidenceable_id' => $receiving->id,
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'description' => 'Foto bukti penerimaan fisik / timbangan barang',
                        'is_public' => false,
                        'uploaded_at' => now(),
                    ]);
                }
            }

            // Simpan item-item penerimaan
            foreach ($itemsData as $idx => $row) {
                $pItem = PurchaseItem::findOrFail($row['purchase_item_id']);

                $rItem = ReceivingItem::create([
                    'receiving_id' => $receiving->id,
                    'purchase_item_id' => $pItem->id,
                    'material_id' => $pItem->material_id,
                    'qty_received' => $row['qty_received'],
                    'lot_number_input' => $row['lot_number_input'] ?? null,
                    'expiry_date_input' => ! empty($row['expiry_date_input']) ? $row['expiry_date_input'] : null,
                    'kondisi_dilaporkan' => $row['kondisi_dilaporkan'] ?? 'Kemasan utuh, segar',
                ]);

                // Jika terkonfirmasi, terbitkan lot bahan dan pergerakan stok (RECEIVE_IN)
                if ($isConfirmed) {
                    $barcode = MaterialLot::generateBarcode($idSppg, $receivedAt->toDateString());
                    $lotNo = ! empty($rItem->lot_number_input) ? $rItem->lot_number_input : $barcode;

                    $lot = MaterialLot::create([
                        'receiving_item_id' => $rItem->id,
                        'material_id' => $rItem->material_id,
                        'supplier_id' => $purchase->supplier_id,
                        'id_sppg' => $idSppg,
                        'lot_number' => $lotNo,
                        'barcode' => $barcode,
                        'received_date' => $receivedAt->toDateString(),
                        'expiry_date' => $rItem->expiry_date_input,
                        'initial_qty' => $rItem->qty_received,
                        'current_qty' => $rItem->qty_received,
                        'unit_cost' => $pItem->unit_price,
                        'status' => 'available',
                        'is_locked' => true,
                    ]);

                    StockMovement::create([
                        'material_lot_id' => $lot->id,
                        'created_by' => $staff?->id,
                        'movement_type' => 'RECEIVE_IN',
                        'direction' => 'IN',
                        'qty' => $rItem->qty_received,
                        'reference_type' => 'receiving_items',
                        'reference_id' => $rItem->id,
                        'created_at' => now(),
                    ]);
                }
            }

            // Jika terkonfirmasi, hitung ulang status PO induk
            if ($isConfirmed) {
                $this->recalculatePurchaseStatus($purchase);
                AuditTrail::catat('confirm', $receiving, null, [
                    'receiving_no' => $receiving->receiving_no,
                    'purchase_no' => $purchase->purchase_no,
                    'status' => 'confirmed',
                ]);
            } else {
                AuditTrail::catat('create', $receiving, null, [
                    'receiving_no' => $receiving->receiving_no,
                    'purchase_no' => $purchase->purchase_no,
                    'status' => 'draft',
                ]);
            }

            return $receiving;
        });

        $message = $action === 'confirm'
            ? "Penerimaan {$receiving->receiving_no} berhasil dikonfirmasi dan stok telah bertambah."
            : "Draft penerimaan {$receiving->receiving_no} berhasil disimpan.";

        if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
            return response()->json([
                'success' => true,
                'message' => $message,
                'receiving_id' => $receiving->id,
            ]);
        }

        return redirect()->route('staff.receivings.index')->with('success', $message);
    }

    /**
     * Konfirmasi penerimaan yang masih berstatus draft.
     */
    public function confirm(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $idSppg = $this->resolveSppgId();
        $staff = $this->getAuthenticatedStaff();

        $receiving = Receiving::query()
            ->with(['purchase', 'items.purchaseItem', 'evidences'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        if ($receiving->status !== 'draft') {
            $msg = 'Dokumen penerimaan ini sudah dikonfirmasi atau telah dibatalkan.';
            if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        // Validasi evidence minimal 1
        $hasExistingEvidence = $receiving->evidences()->exists();
        $hasNewEvidence = $request->hasFile('evidence_files');
        if (! $hasExistingEvidence && ! $hasNewEvidence) {
            $msg = 'Lampirkan minimal satu foto nota atau fisik barang saat konfirmasi.';
            if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        DB::transaction(function () use ($request, $receiving, $idSppg, $staff) {
            // Simpan foto baru jika ada
            if ($request->hasFile('evidence_files')) {
                foreach ($request->file('evidence_files') as $file) {
                    $path = app(SupabaseStorageService::class)->uploadEvidence($file, 'receivings');
                    Evidence::create([
                        'uploaded_by' => $staff?->id,
                        'evidenceable_type' => 'receivings',
                        'evidenceable_id' => $receiving->id,
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'description' => 'Foto bukti penerimaan fisik / timbangan barang',
                        'is_public' => false,
                        'uploaded_at' => now(),
                    ]);
                }
            }

            $receiving->update([
                'status' => 'confirmed',
                'is_locked' => true,
                'confirmed_at' => now(),
            ]);

            foreach ($receiving->items as $idx => $rItem) {
                $pItem = $rItem->purchaseItem;
                $receivedDate = $receiving->received_at ? $receiving->received_at->toDateString() : date('Y-m-d');
                $barcode = MaterialLot::generateBarcode($idSppg, $receivedDate);
                $lotNo = $rItem->lot_number_input ?: $barcode;

                $expiryDate = $rItem->expiry_date_input ?: Carbon::parse($receivedDate)->addDays(14)->toDateString();

                $lot = MaterialLot::create([
                    'receiving_item_id' => $rItem->id,
                    'material_id' => $rItem->material_id,
                    'supplier_id' => $receiving->purchase->supplier_id,
                    'id_sppg' => $idSppg,
                    'lot_number' => $lotNo,
                    'barcode' => $barcode,
                    'received_date' => $receivedDate,
                    'expiry_date' => $expiryDate,
                    'initial_qty' => $rItem->qty_received,
                    'current_qty' => $rItem->qty_received,
                    'unit_cost' => $pItem?->unit_price ?? 0,
                    'status' => 'available',
                    'is_locked' => true,
                ]);

                StockMovement::create([
                    'material_lot_id' => $lot->id,
                    'created_by' => $staff?->id,
                    'movement_type' => 'RECEIVE_IN',
                    'direction' => 'IN',
                    'qty' => $rItem->qty_received,
                    'reference_type' => 'receiving_items',
                    'reference_id' => $rItem->id,
                    'created_at' => now(),
                ]);
            }

            $this->recalculatePurchaseStatus($receiving->purchase);

            AuditTrail::catat('confirm', $receiving, ['status' => 'draft'], ['status' => 'confirmed']);
        });

        $msg = "Penerimaan {$receiving->receiving_no} berhasil dikonfirmasi.";
        if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('staff.receivings.index')->with('success', $msg);
    }

    /**
     * Batalkan penerimaan yang berstatus draft (voided tanpa dampak stok).
     */
    public function void(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $idSppg = $this->resolveSppgId();

        $receiving = Receiving::where('id_sppg', $idSppg)->findOrFail($id);

        if ($receiving->status !== 'draft') {
            $msg = 'Penerimaan yang sudah dikonfirmasi hanya dapat dibatalkan melalui pengajuan Koreksi.';
            if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        DB::transaction(function () use ($receiving) {
            $receiving->update([
                'status' => 'voided',
            ]);

            AuditTrail::catat('void', $receiving, ['status' => 'draft'], ['status' => 'voided']);
        });

        $msg = "Penerimaan {$receiving->receiving_no} berhasil dibatalkan.";
        if ($request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json' || $request->query('format') === 'json') {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('staff.receivings.index')->with('success', $msg);
    }

    /**
     * Ajukan permohonan koreksi (edit) untuk dokumen penerimaan yang sudah dikonfirmasi.
     */
    public function requestCorrection(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $idSppg = $this->resolveSppgId();
        $staff = $this->getAuthenticatedStaff();

        $receiving = Receiving::query()
            ->with(['purchase', 'items.material', 'items.purchaseItem', 'items.lot'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        if (! $receiving->canRequestCorrection()) {
            return $this->correctionErrorResponse(
                $request,
                'Pengajuan koreksi edit hanya dapat dilakukan untuk penerimaan yang sudah dikonfirmasi.'
            );
        }

        $validated = $request->validate([
            'target_table' => ['required', 'in:receiving_items,receivings'],
            'target_id' => ['required', 'integer'],
            'field_name' => ['required', 'string'],
            'new_value' => ['required', 'string', 'max:500'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'evidence_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'reason.required' => 'Alasan pengajuan koreksi wajib diisi.',
            'reason.min' => 'Alasan pengajuan koreksi minimal 5 karakter.',
            'new_value.required' => 'Nilai baru yang diajukan wajib diisi.',
        ]);

        $targetTable = $validated['target_table'];
        $targetId = (int) $validated['target_id'];
        $fieldName = $validated['field_name'];

        [$oldValue, $newValue, $validationError] = $this->resolveAndValidateCorrectionTarget(
            $receiving,
            $targetTable,
            $targetId,
            $fieldName,
            $validated['new_value']
        );

        if ($validationError !== null) {
            return $this->correctionErrorResponse($request, $validationError);
        }

        if ((string) $oldValue === (string) $newValue) {
            return $this->correctionErrorResponse(
                $request,
                'Nilai baru harus berbeda dengan nilai saat ini.'
            );
        }

        $hasPending = CorrectionRequest::where('id_sppg', $idSppg)
            ->where('target_table', $targetTable)
            ->where('target_id', $targetId)
            ->where('field_name', $fieldName)
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return $this->correctionErrorResponse(
                $request,
                'Permohonan koreksi untuk kolom ini sudah ada dan sedang menunggu peninjauan Kepala SPPG.'
            );
        }

        $koreksi = DB::transaction(function () use ($request, $idSppg, $staff, $targetTable, $targetId, $fieldName, $oldValue, $newValue, $validated) {
            do {
                $requestNo = 'CR-RCV-'.date('Ymd').'-'.strtoupper(substr(uniqid('', true), -4));
            } while (CorrectionRequest::where('request_no', $requestNo)->exists());

            $cr = CorrectionRequest::create([
                'id_sppg' => $idSppg,
                'requested_by' => $staff?->id,
                'request_no' => $requestNo,
                'target_table' => $targetTable,
                'target_id' => $targetId,
                'field_name' => $fieldName,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'reason' => trim($validated['reason']),
                'status' => 'pending',
                'requested_at' => now(),
            ]);

            if ($request->hasFile('evidence_file')) {
                $file = $request->file('evidence_file');
                $path = app(SupabaseStorageService::class)->uploadEvidence($file, 'corrections');
                Evidence::create([
                    'uploaded_by' => $staff?->id,
                    'evidenceable_type' => 'correction_requests',
                    'evidenceable_id' => $cr->id,
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'description' => 'Lampiran bukti pendukung pengajuan koreksi penerimaan',
                    'is_public' => false,
                    'uploaded_at' => now(),
                ]);
            }

            AuditTrail::catatKoreksi('correction_request', $cr);

            return $cr;
        });

        $msg = "Permohonan koreksi {$koreksi->kode_pengajuan} untuk penerimaan {$receiving->receiving_no} berhasil diajukan ke Kepala SPPG.";

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'correction_request_id' => $koreksi->id,
                'request_no' => $koreksi->kode_pengajuan,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Validasi target, kolom, dan nilai baru pengajuan koreksi penerimaan.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function resolveAndValidateCorrectionTarget(
        Receiving $receiving,
        string $targetTable,
        int $targetId,
        string $fieldName,
        string $rawNewValue
    ): array {
        $trimmedNew = trim($rawNewValue);

        if ($targetTable === 'receivings') {
            if ($targetId !== (int) $receiving->id) {
                return [null, null, 'Target dokumen penerimaan tidak valid.'];
            }
            if ($fieldName !== 'received_at') {
                return [null, null, 'Kolom koreksi dokumen penerimaan tidak didukung.'];
            }

            try {
                $parsedNew = Carbon::parse($trimmedNew);
            } catch (\Throwable) {
                return [null, null, 'Format waktu terima tidak valid.'];
            }

            $oldVal = $receiving->received_at ? $receiving->received_at->format('Y-m-d H:i') : '';

            return [$oldVal, $parsedNew->format('Y-m-d H:i'), null];
        }

        /** @var ?ReceivingItem $rItem */
        $rItem = $receiving->items->firstWhere('id', $targetId);
        if (! $rItem) {
            return [null, null, 'Item penerimaan tidak ditemukan pada dokumen ini.'];
        }

        $allowedFields = ['qty_received', 'expiry_date_input', 'lot_number_input', 'kondisi_dilaporkan'];
        if (! in_array($fieldName, $allowedFields, true)) {
            return [null, null, 'Kolom koreksi item penerimaan tidak didukung.'];
        }

        if ($fieldName === 'qty_received') {
            if (! is_numeric($trimmedNew) || (float) $trimmedNew <= 0) {
                return [null, null, 'Jumlah diterima harus berupa angka lebih dari 0.'];
            }

            $newQty = (float) $trimmedNew;
            $maxAllowed = (float) $rItem->qty_received + max(0, (float) ($rItem->purchaseItem?->qty_remaining ?? 0));
            if ($newQty > $maxAllowed) {
                $satuan = $rItem->material?->satuan ?? 'unit';

                return [null, null, "Jumlah diterima melebihi batas sisa pesanan (maks. {$maxAllowed} {$satuan})."];
            }

            $lot = $rItem->lot;
            if ($lot) {
                $usedQty = max(0, (float) $lot->initial_qty - (float) $lot->current_qty);
                if ($newQty < $usedQty) {
                    $satuan = $rItem->material?->satuan ?? 'unit';

                    return [null, null, "Jumlah diterima tidak boleh kurang dari stok yang sudah terpakai ({$usedQty} {$satuan})."];
                }
            }

            return [(string) (float) $rItem->qty_received, (string) $newQty, null];
        }

        if ($fieldName === 'expiry_date_input') {
            try {
                $newExpiry = Carbon::parse($trimmedNew)->startOfDay();
            } catch (\Throwable) {
                return [null, null, 'Format tanggal kedaluwarsa tidak valid.'];
            }

            if ($receiving->received_at && $newExpiry->lt($receiving->received_at->copy()->startOfDay())) {
                return [null, null, 'Tanggal kedaluwarsa tidak boleh sebelum tanggal terima.'];
            }

            $oldExpiry = $rItem->expiry_date_input ? Carbon::parse($rItem->expiry_date_input)->format('Y-m-d') : '';

            return [$oldExpiry, $newExpiry->format('Y-m-d'), null];
        }

        if ($fieldName === 'lot_number_input') {
            if ($trimmedNew === '' || mb_strlen($trimmedNew) > 100) {
                return [null, null, 'Nomor lot kemasan harus diisi (maksimal 100 karakter).'];
            }

            $oldLotNo = (string) ($rItem->lot_number_input ?: ($rItem->lot?->lot_number ?? ''));

            return [$oldLotNo, $trimmedNew, null];
        }

        if ($trimmedNew === '' || mb_strlen($trimmedNew) > 500) {
            return [null, null, 'Kondisi fisik harus diisi (maksimal 500 karakter).'];
        }

        return [(string) ($rItem->kondisi_dilaporkan ?? ''), $trimmedNew, null];
    }

    private function wantsJsonResponse(Request $request): bool
    {
        return $request->ajax()
            || $request->wantsJson()
            || $request->header('Accept') === 'application/json'
            || $request->query('format') === 'json';
    }

    private function correctionErrorResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($this->wantsJsonResponse($request)) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->withInput()->with('error', $message);
    }

    /**
     * Ambil seluruh pengajuan koreksi yang terkait dengan penerimaan beserta item-itemnya.
     */
    private function getCorrectionRequestsForReceiving(Receiving $receiving): Collection
    {
        $itemIds = $receiving->items->pluck('id')->all();

        return CorrectionRequest::query()
            ->with(['requester', 'reviewer', 'evidences'])
            ->where('id_sppg', $receiving->id_sppg)
            ->where(function ($q) use ($receiving, $itemIds) {
                $q->where(fn ($sub) => $sub->where('target_table', 'receivings')->where('target_id', $receiving->id));
                if (! empty($itemIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('target_table', 'receiving_items')->whereIn('target_id', $itemIds));
                }
            })
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Ambil daftar ID penerimaan pada halaman aktif yang masih memiliki pengajuan koreksi pending.
     *
     * @return array<int, bool>
     */
    private function getPendingCorrectionReceivingIds(int $idSppg, Collection $receivings): array
    {
        if ($receivings->isEmpty()) {
            return [];
        }

        $receivingIds = $receivings->pluck('id')->all();
        $itemToReceiving = [];
        foreach ($receivings as $rcv) {
            foreach ($rcv->items as $item) {
                $itemToReceiving[$item->id] = $rcv->id;
            }
        }
        $itemIds = array_keys($itemToReceiving);

        $pending = CorrectionRequest::query()
            ->where('id_sppg', $idSppg)
            ->where('status', 'pending')
            ->where(function ($q) use ($receivingIds, $itemIds) {
                $q->where(fn ($sub) => $sub->where('target_table', 'receivings')->whereIn('target_id', $receivingIds));
                if (! empty($itemIds)) {
                    $q->orWhere(fn ($sub) => $sub->where('target_table', 'receiving_items')->whereIn('target_id', $itemIds));
                }
            })
            ->get(['target_table', 'target_id']);

        $result = [];
        foreach ($pending as $cr) {
            if ($cr->target_table === 'receivings') {
                $result[(int) $cr->target_id] = true;
            } elseif (isset($itemToReceiving[$cr->target_id])) {
                $result[(int) $itemToReceiving[$cr->target_id]] = true;
            }
        }

        return $result;
    }

    /**
     * Cetak label barcode untuk satu lot material.
     */
    public function printBarcode(int $id, int $lotId): View
    {
        $idSppg = $this->resolveSppgId();

        $receiving = Receiving::query()
            ->with(['purchase.supplier', 'sppg'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        $lot = MaterialLot::query()
            ->with(['material', 'supplier'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($lotId);

        $sppg = $receiving->sppg;

        return view('staff.receivings.barcode', [
            'receiving' => $receiving,
            'lots' => collect([$lot]),
            'sppg' => $sppg,
        ]);
    }

    /**
     * Cetak semua label barcode untuk sebuah penerimaan.
     */
    public function printAllBarcodes(int $id): View
    {
        $idSppg = $this->resolveSppgId();

        $receiving = Receiving::query()
            ->with(['purchase.supplier', 'sppg', 'items.lot.material', 'items.lot.supplier'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        $lots = $receiving->items->map(fn ($item) => $item->lot)->filter()->values();
        $sppg = $receiving->sppg;

        return view('staff.receivings.barcode', [
            'receiving' => $receiving,
            'lots' => $lots,
            'sppg' => $sppg,
        ]);
    }

    /**
     * Hitung ulang status PO induk berdasarkan total barang yang telah diterima.
     */
    protected function recalculatePurchaseStatus(Purchase $purchase): void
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

        $newStatus = $purchase->status;
        if ($allFulfilled) {
            $newStatus = 'received';
        } elseif ($anyReceived) {
            $newStatus = 'received_partial';
        }

        if ($newStatus !== $purchase->status) {
            $old = $purchase->status;
            $purchase->update(['status' => $newStatus]);
            AuditTrail::catat('toggle_status', $purchase, ['status' => $old], ['status' => $newStatus]);
        }
    }

    /**
     * Ambil staff login aktif.
     */
    protected function getAuthenticatedStaff(): ?Staff
    {
        if (Auth::guard('staff')->check()) {
            return Auth::guard('staff')->user();
        }

        if (Auth::check()) {
            $user = Auth::user();
            $staff = Staff::where('id_user', $user->id_user)->first();
            if ($staff) {
                return $staff;
            }
        }

        return Staff::first();
    }

    /**
     * Resolve ID SPPG aktif.
     */
    protected function resolveSppgId(): int
    {
        $staff = $this->getAuthenticatedStaff();
        $idSppg = $staff?->id_sppg;

        if (! $idSppg && Auth::check()) {
            $idSppg = DB::table(Keys::SPPG_TABLE)->where(Keys::SPPG_OWNER, Auth::id())->value(Keys::SPPG_PK);
        }

        if (! $idSppg) {
            $idSppg = DB::table(Keys::SPPG_TABLE)->orderBy(Keys::SPPG_PK)->value(Keys::SPPG_PK);
        }

        abort_unless($idSppg, 403, 'Akun ini tidak terhubung ke SPPG mana pun.');

        return (int) $idSppg;
    }
}
