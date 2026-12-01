<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditTrail;
use App\Models\Evidence;
use App\Models\ProcessingStep;
use App\Models\ProductionBatch;
use App\Models\Staff;
use App\Services\SupabaseStorageService;
use App\Support\Keys;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengolahanController extends Controller
{
    /**
     * Tampilkan daftar batch yang sedang dalam tahap pengolahan (status confirmed & processing).
     */
    public function index(Request $request): View
    {
        $idSppg = $this->resolveSppgId();

        $dateFilter = $request->input('date');
        $batchIdFilter = $request->input('batch_id');
        $statusFilter = trim((string) $request->input('status', 'aktif'));

        $allowedStatuses = ['confirmed', 'processing', 'ready', 'distributed', 'completed'];

        $query = ProductionBatch::query()
            ->with([
                'menu',
                'recipe',
                'creator',
                'preDistributionCheck',
                'processingSteps' => function ($q) {
                    $q->orderBy('started_at', 'asc')->with(['recorder', 'evidences']);
                },
            ])
            ->where('id_sppg', $idSppg);

        if ($batchIdFilter) {
            $query->where('id', $batchIdFilter)->whereIn('status', $allowedStatuses);
        } elseif ($statusFilter === 'selesai') {
            $query->whereIn('status', ['ready', 'distributed', 'completed']);
        } elseif ($statusFilter === 'semua') {
            $query->whereIn('status', $allowedStatuses);
        } else {
            $query->whereIn('status', ['confirmed', 'processing']);
        }

        if ($dateFilter) {
            $query->whereDate('production_date', $dateFilter);
        }

        $today = Carbon::today()->toDateString();

        $batches = $query->orderByRaw('CASE WHEN production_date = ? THEN 0 ELSE 1 END', [$today])
            ->orderBy('production_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Statistik Pengolahan
        $stats = [
            'siap_diolah' => ProductionBatch::where('id_sppg', $idSppg)->where('status', 'confirmed')->count(),
            'sedang_diproses' => ProductionBatch::where('id_sppg', $idSppg)->where('status', 'processing')->count(),
            'tahap_selesai_hari_ini' => ProcessingStep::whereHas('batch', fn ($q) => $q->where('id_sppg', $idSppg))
                ->where('status', 'done')
                ->whereDate('ended_at', Carbon::today())
                ->count(),
            'total_aktif' => ProductionBatch::where('id_sppg', $idSppg)->whereIn('status', ['confirmed', 'processing'])->count(),
        ];

        // Daftar batch aktif untuk modal Tambah Tahap
        $activeBatchOptions = ProductionBatch::where('id_sppg', $idSppg)
            ->whereIn('status', ['confirmed', 'processing'])
            ->with('menu')
            ->orderByRaw('CASE WHEN production_date = ? THEN 0 ELSE 1 END', [$today])
            ->orderBy('production_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Daftar semua batch (aktif & sudah selesai olah) untuk dropdown filter Pilih Batch
        $allBatchFilterOptions = ProductionBatch::where('id_sppg', $idSppg)
            ->whereIn('status', $allowedStatuses)
            ->with('menu')
            ->orderByRaw('CASE WHEN production_date = ? THEN 0 ELSE 1 END', [$today])
            ->orderBy('production_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('staff.pengolahan.index', compact(
            'batches',
            'stats',
            'activeBatchOptions',
            'allBatchFilterOptions',
            'dateFilter',
            'batchIdFilter',
            'statusFilter'
        ));
    }

    /**
     * Tambah tahap pengolahan baru pada batch (status confirmed atau processing).
     * Aturan: Tahap pertama pada batch berstatus 'confirmed' secara otomatis mengubah status batch jadi 'processing'.
     */
    public function storeStep(Request $request): RedirectResponse|JsonResponse
    {
        $idSppg = $this->resolveSppgId();
        $staff = $this->getAuthenticatedStaff();

        $validated = $request->validate([
            'production_batch_id' => ['required', 'exists:production_batches,id'],
            'step_name' => ['required', 'string', 'max:150'],
            'started_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'evidence_file' => ['nullable', 'required_without:evidence_files', 'file', 'image', 'max:10240'],
            'evidence_files' => ['nullable', 'required_without:evidence_file', 'array', 'min:1'],
            'evidence_files.*' => ['file', 'image', 'max:10240'],
        ], [
            'evidence_file.required_without' => 'Foto bukti aktivitas wajib diunggah (minimal 1 foto).',
            'evidence_files.required_without' => 'Foto bukti aktivitas wajib diunggah (minimal 1 foto).',
            'evidence_files.min' => 'Foto bukti aktivitas wajib diunggah (minimal 1 foto).',
        ]);

        try {
            $step = DB::transaction(function () use ($validated, $idSppg, $staff, $request) {
                $batch = ProductionBatch::where('id_sppg', $idSppg)
                    ->whereIn('status', ['confirmed', 'processing'])
                    ->findOrFail($validated['production_batch_id']);

                $step = ProcessingStep::create([
                    'production_batch_id' => $batch->id,
                    'recorded_by' => $staff?->id,
                    'step_name' => trim($validated['step_name']),
                    'started_at' => Carbon::parse($validated['started_at']),
                    'ended_at' => null,
                    'status' => 'in_progress',
                    'note' => $validated['note'] ?? null,
                ]);

                // Simpan bukti foto jika ada (bisa lebih dari 1 foto)
                $filesToUpload = [];
                if ($request->hasFile('evidence_files')) {
                    $files = $request->file('evidence_files');
                    if (is_array($files)) {
                        $filesToUpload = array_merge($filesToUpload, $files);
                    } else {
                        $filesToUpload[] = $files;
                    }
                }
                if ($request->hasFile('evidence_file')) {
                    $filesToUpload[] = $request->file('evidence_file');
                }

                foreach ($filesToUpload as $file) {
                    $path = app(SupabaseStorageService::class)->uploadEvidence($file, 'processing');

                    Evidence::create([
                        'uploaded_by' => $staff?->id,
                        'evidenceable_type' => 'processing_steps',
                        'evidenceable_id' => $step->id,
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'description' => "Foto bukti tahap: {$step->step_name}",
                        'is_public' => true,
                        'uploaded_at' => now(),
                    ]);
                }

                // Logika: Tahap pertama pada batch confirmed mengubah batch menjadi processing
                if ($batch->status === 'confirmed') {
                    $batch->status = 'processing';
                    $batch->save();
                }

                AuditTrail::catat('create', $step, null, [
                    'step_name' => $step->step_name,
                    'batch_code' => $batch->batch_code,
                    'started_at' => $step->started_at->format('Y-m-d H:i'),
                ]);

                return $step;
            });

            $msg = "Tahap \"{$step->step_name}\" berhasil ditambahkan ke alur pengolahan.";
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Selesaikan tahap pengolahan: isi ended_at (>= started_at), status -> done.
     */
    public function completeStep(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $idSppg = $this->resolveSppgId();
        $staff = $this->getAuthenticatedStaff();

        $validated = $request->validate([
            'ended_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'evidence_file' => ['nullable', 'file', 'image', 'max:10240'],
            'evidence_files' => ['nullable', 'array'],
            'evidence_files.*' => ['file', 'image', 'max:10240'],
        ]);

        try {
            DB::transaction(function () use ($id, $validated, $idSppg, $staff, $request) {
                $step = ProcessingStep::whereHas('batch', fn ($q) => $q->where('id_sppg', $idSppg))
                    ->findOrFail($id);

                if ($step->status === 'done') {
                    throw new \InvalidArgumentException('Tahap ini sudah ditandai selesai sebelumnya.');
                }

                $endedAt = Carbon::parse($validated['ended_at']);
                if ($endedAt->copy()->startOfMinute()->lt($step->started_at->copy()->startOfMinute())) {
                    throw new \InvalidArgumentException('Waktu selesai tidak boleh lebih awal dari waktu mulai.');
                }

                // Kumpulkan file bukti foto jika diunggah
                $filesToUpload = [];
                if ($request->hasFile('evidence_files')) {
                    $files = $request->file('evidence_files');
                    if (is_array($files)) {
                        $filesToUpload = array_merge($filesToUpload, $files);
                    } else {
                        $filesToUpload[] = $files;
                    }
                }
                if ($request->hasFile('evidence_file')) {
                    $filesToUpload[] = $request->file('evidence_file');
                }

                // Verifikasi keberadaan foto dokumentasi (wajib jika belum ada foto sebelumnya)
                if ($step->evidences()->count() === 0 && empty($filesToUpload)) {
                    throw new \InvalidArgumentException('Foto dokumentasi wajib diunggah untuk menyelesaikan tahap ini demi transparansi dan penjaminan mutu MBG.');
                }

                $step->ended_at = $endedAt;
                $step->status = 'done';

                if (! empty($validated['note'])) {
                    $step->note = $step->note ? ($step->note."\nCatatan Selesai: ".$validated['note']) : $validated['note'];
                }

                $step->save();

                foreach ($filesToUpload as $file) {
                    $path = app(SupabaseStorageService::class)->uploadEvidence($file, 'processing');

                    Evidence::create([
                        'uploaded_by' => $staff?->id,
                        'evidenceable_type' => 'processing_steps',
                        'evidenceable_id' => $step->id,
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'description' => "Foto bukti penyelesaian tahap: {$step->step_name}",
                        'is_public' => true,
                        'uploaded_at' => now(),
                    ]);
                }

                AuditTrail::catat('update', $step, ['status' => 'in_progress'], [
                    'status' => 'done',
                    'ended_at' => $endedAt->format('Y-m-d H:i'),
                ]);
            });

            $msg = 'Tahap pengolahan berhasil diselesaikan.';
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tambah foto dokumentasi bukti pada tahap pengolahan yang sudah ada.
     */
    public function uploadStepEvidences(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $idSppg = $this->resolveSppgId();
        $staff = $this->getAuthenticatedStaff();

        $request->validate([
            'evidence_file' => ['nullable', 'file', 'image', 'max:10240'],
            'evidence_files' => ['nullable', 'array'],
            'evidence_files.*' => ['file', 'image', 'max:10240'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $request->hasFile('evidence_file') && ! $request->hasFile('evidence_files')) {
            $msg = 'Pilih minimal satu file foto dokumentasi.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        try {
            $step = ProcessingStep::whereHas('batch', fn ($q) => $q->where('id_sppg', $idSppg))->findOrFail($id);

            $filesToUpload = [];
            if ($request->hasFile('evidence_files')) {
                $files = $request->file('evidence_files');
                if (is_array($files)) {
                    $filesToUpload = array_merge($filesToUpload, $files);
                } else {
                    $filesToUpload[] = $files;
                }
            }
            if ($request->hasFile('evidence_file')) {
                $filesToUpload[] = $request->file('evidence_file');
            }

            $desc = $request->input('description') ?: "Foto dokumentasi proses: {$step->step_name}";

            foreach ($filesToUpload as $file) {
                $path = app(SupabaseStorageService::class)->uploadEvidence($file, 'processing');
                Evidence::create([
                    'uploaded_by' => $staff?->id,
                    'evidenceable_type' => 'processing_steps',
                    'evidenceable_id' => $step->id,
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'description' => $desc,
                    'is_public' => true,
                    'uploaded_at' => now(),
                ]);
            }

            $count = count($filesToUpload);
            $msg = "{$count} foto dokumentasi berhasil ditambahkan ke tahap \"{$step->step_name}\".";

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Selesaikan seluruh proses pengolahan batch.
     * Validasi: 3 tahap penting (persiapan bahan, pemasakan/pengolahan, pengemasan)
     * wajib berstatus selesai dan masing-masing memiliki foto dokumentasi.
     */
    public function completeBatch(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $idSppg = $this->resolveSppgId();
        $batch = ProductionBatch::with(['processingSteps.evidences', 'menu'])
            ->where('id_sppg', $idSppg)
            ->findOrFail($id);

        $status = $batch->essential_steps_status;
        if (! $status['all_complete']) {
            $missing = [];
            if (! $status['persiapan']['is_complete']) {
                $missing[] = 'Persiapan Bahan ('.(! $status['persiapan']['is_done'] ? 'belum selesai' : 'belum ada foto bukti').')';
            }
            if (! $status['pemasakan']['is_complete']) {
                $missing[] = 'Pemasakan/Pengolahan ('.(! $status['pemasakan']['is_done'] ? 'belum selesai' : 'belum ada foto bukti').')';
            }
            if (! $status['pengemasan']['is_complete']) {
                $missing[] = 'Pengemasan ('.(! $status['pengemasan']['is_done'] ? 'belum selesai' : 'belum ada foto bukti').')';
            }

            $msg = 'Proses pengolahan belum lengkap: '.implode(', ', $missing).'. Ketiga tahap penting wajib berstatus selesai dan memiliki foto dokumentasi.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $unfinishedSteps = $batch->processingSteps
            ->where('status', '!=', 'done')
            ->pluck('step_name')
            ->values()
            ->all();

        if (! empty($unfinishedSteps)) {
            $msg = 'Masih ada tahap pengolahan yang belum diselesaikan: '.implode(', ', $unfinishedSteps).'. Selesaikan seluruh tahap terlebih dahulu sebelum mencatat hasil.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $msg = "Seluruh proses pengolahan batch {$batch->batch_code} selesai dengan dokumentasi lengkap. Silakan lanjutkan ke pencatatan hasil porsi & uji fisik.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'redirect_url' => route('staff.hasil.index', ['batch_id' => $batch->id]),
            ]);
        }

        return redirect()->route('staff.hasil.index', ['batch_id' => $batch->id])->with('success', $msg);
    }

    /**
     * Helper ambil staf aktif
     */
    protected function getAuthenticatedStaff(): ?Staff
    {
        $user = Auth::guard('staff')->user();
        if ($user instanceof Staff) {
            return $user;
        }

        $authUser = Auth::user();
        if ($authUser) {
            $staff = Staff::where('email', $authUser->email)->first();
            if ($staff) {
                return $staff;
            }
        }

        return Staff::first();
    }

    /**
     * Helper ambil id SPPG aktif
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
