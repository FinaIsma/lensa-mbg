<?php

namespace App\Models;

use App\Support\Keys;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductionBatch extends Model
{
    use HasFactory;

    protected $table = 'production_batches';

    protected $fillable = [
        'menu_id',
        'recipe_id',
        'id_sppg',
        'created_by',
        'batch_code',
        'production_date',
        'target_porsi',
        'actual_porsi',
        'total_cost',
        'status',
        'is_locked',
    ];

    protected $casts = [
        'production_date' => 'date',
        'target_porsi' => 'integer',
        'actual_porsi' => 'integer',
        'total_cost' => 'decimal:2',
        'is_locked' => 'boolean',
    ];

    /**
     * Relasi ke Menu
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    /**
     * Relasi ke Resep (snapshot versi aktif saat dibuat)
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class, 'recipe_id');
    }

    /**
     * Relasi ke SPPG
     */
    public function sppg(): BelongsTo
    {
        return $this->belongsTo(Sppg::class, 'id_sppg', Keys::SPPG_PK);
    }

    /**
     * Relasi ke Staff pembuat
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'created_by');
    }

    /**
     * Relasi ke pemakaian lot bahan
     */
    public function materialUsages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class, 'production_batch_id');
    }

    /**
     * Relasi ke tahap pengolahan (urut berdasarkan started_at asc)
     */
    public function processingSteps(): HasMany
    {
        return $this->hasMany(ProcessingStep::class, 'production_batch_id')
            ->orderBy('started_at', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Relasi ke hasil produksi (pre-distribution check)
     */
    public function preDistributionCheck(): HasOne
    {
        return $this->hasOne(PreDistributionCheck::class, 'production_batch_id');
    }

    /**
     * Relasi ke daftar pengiriman distribusi
     */
    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class, 'production_batch_id');
    }

    /**
     * Sisa porsi batch yang belum dialokasikan ke pengiriman
     */
    public function getSisaPorsiSiapKirimAttribute(): int
    {
        $actual = (int) ($this->actual_porsi ?? 0);
        $allocated = (int) $this->distributions()
            ->where('status', '!=', 'cancelled')
            ->sum('portions_sent');

        return max(0, $actual - $allocated);
    }

    /**
     * Bukti foto terkait batch
     */
    public function evidences(): HasMany
    {
        return $this->hasMany(Evidence::class, 'evidenceable_id', 'id')
            ->where('evidenceable_type', 'production_batches');
    }

    /**
     * Susut produksi = target_porsi - actual_porsi
     */
    public function getSusutProduksiAttribute(): ?int
    {
        if ($this->actual_porsi === null) {
            return null;
        }

        return max(0, $this->target_porsi - $this->actual_porsi);
    }

    /**
     * Biaya per porsi = total_cost / actual_porsi (terhitung, kosong sebelum ada hasil)
     */
    public function getBiayaPerPorsiAttribute(): ?float
    {
        if (! $this->actual_porsi || $this->actual_porsi <= 0 || ! $this->total_cost) {
            return null;
        }

        return round((float) $this->total_cost / (float) $this->actual_porsi, 2);
    }

    /**
     * Estimasi biaya per porsi berdasarkan target (untuk batch confirmed sebelum ada actual_porsi)
     */
    public function getEstimasiBiayaPerPorsiAttribute(): ?float
    {
        if (! $this->target_porsi || $this->target_porsi <= 0 || ! $this->total_cost) {
            return null;
        }

        return round((float) $this->total_cost / (float) $this->target_porsi, 2);
    }

    /**
     * Label status bahasa Indonesia yang rapi
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'confirmed' => 'Terkonfirmasi',
            'processing' => 'Pengolahan',
            'ready' => 'Siap Distribusi',
            'distributed' => 'Didistribusikan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Kelas badge warna status:
     * - draft: abu-abu
     * - confirmed, processing, ready, distributed: kuning / amber
     * - completed: hijau
     * - cancelled: merah
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'badge-draft',
            'confirmed', 'processing', 'ready', 'distributed' => 'badge-ordered', // warna kuning/amber
            'completed' => 'badge-received', // warna hijau
            'cancelled' => 'badge-cancelled', // warna merah
            default => 'badge-draft',
        };
    }

    /**
     * Tahap penting / minimal yang wajib diisi:
     * 1. Persiapan bahan
     * 2. Pemasakan / pengolahan
     * 3. Pengemasan
     * Masing-masing harus selesai dan memiliki foto dokumentasi.
     */
    public function getEssentialStepsStatusAttribute(): array
    {
        $steps = $this->relationLoaded('processingSteps')
            ? $this->processingSteps
            : $this->processingSteps()->with('evidences')->get();

        $steps->each(fn (ProcessingStep $step) => $step->loadMissing('evidences'));

        $containsAny = static function (?string $stepName, array $keywords): bool {
            $normalized = strtolower(trim((string) $stepName));
            if ($normalized === '') {
                return false;
            }

            foreach ($keywords as $keyword) {
                if (str_contains($normalized, $keyword)) {
                    return true;
                }
            }

            return false;
        };

        $pickBestStep = static function (array $keywords) use ($steps, $containsAny): ?ProcessingStep {
            $candidates = $steps->filter(fn (ProcessingStep $s) => $containsAny($s->step_name, $keywords));
            if ($candidates->isEmpty()) {
                return null;
            }

            // Prioritaskan tahap yang sudah selesai DAN punya foto bukti,
            // lalu yang sudah selesai, lalu yang sudah punya foto, lalu ID terbaru.
            return $candidates->sortByDesc(function (ProcessingStep $s) {
                $isDoneScore = $s->status === 'done' ? 2 : 0;
                $hasPhotoScore = $s->evidences->isNotEmpty() ? 1 : 0;

                return (($isDoneScore + $hasPhotoScore) * 10000000000) + ((int) $s->id);
            })->first();
        };

        $stepPersiapan = $pickBestStep(['persiapan', 'nyiap', 'bahan', 'cuci', 'otong']);
        $stepPemasakan = $pickBestStep(['masak', 'olah', 'periksa', 'eriksa', 'goreng', 'rebus', 'ukus', 'anggang', 'bakar', 'umis']);
        $stepPengemasan = $pickBestStep(['pengemasan', 'mengemas', 'kemas', 'pack', 'porsi', 'bungkus', 'plating', 'wadah', 'pemaketan', 'ompreng', 'tray']);

        $checkStep = function (?ProcessingStep $step, string $label, string $defaultName) {
            $exists = $step !== null;
            $isDone = $exists && $step->status === 'done';
            $hasPhoto = $exists && $step->evidences->isNotEmpty();
            $photoCount = $exists ? $step->evidences->count() : 0;
            $isComplete = $isDone && $hasPhoto;

            return [
                'label' => $label,
                'default_name' => $defaultName,
                'step' => $step,
                'exists' => $exists,
                'is_done' => $isDone,
                'has_photo' => $hasPhoto,
                'photo_count' => $photoCount,
                'is_complete' => $isComplete,
            ];
        };

        $persiapanData = $checkStep($stepPersiapan, 'Persiapan Bahan', 'Persiapan bahan');
        $pemasakanData = $checkStep($stepPemasakan, 'Pemasakan / Pengolahan', 'Pemasakan/Pengolahan');
        $pengemasanData = $checkStep($stepPengemasan, 'Pengemasan', 'Pengemasan');

        $allComplete = $persiapanData['is_complete']
            && $pemasakanData['is_complete']
            && $pengemasanData['is_complete'];

        return [
            'persiapan' => $persiapanData,
            'pemasakan' => $pemasakanData,
            'pengemasan' => $pengemasanData,
            'all_complete' => $allComplete,
        ];
    }

    /**
     * Tahap yang disarankan per kategori menu
     */
    public function getSuggestedStepsAttribute(): array
    {
        $kategori = $this->menu?->kategori;

        return match ($kategori) {
            'makanan_siap_santap' => ['Persiapan bahan', 'Pencucian', 'Pemasakan', 'Pengemasan'],
            'paket_siap_konsumsi' => ['Pemeriksaan produk', 'Pengemasan paket'],
            'pangan_siap_olah' => ['Persiapan bahan', 'Pengolahan awal', 'Pengemasan'],
            default => ['Persiapan bahan', 'Pencucian', 'Pemasakan', 'Pengemasan'],
        };
    }

    /**
     * Generate format batch code unik: BTH-YYYYMMDD-NNN
     */
    public static function generateBatchCode(?int $idSppg = null, ?string $date = null): string
    {
        $dateObj = $date ? Carbon::parse($date) : Carbon::today();
        $dateStr = $dateObj->format('Ymd');
        $prefix = "BTH-{$dateStr}-";

        $lastCode = static::query()
            ->where('batch_code', 'like', "{$prefix}%")
            ->orderByDesc('batch_code')
            ->value('batch_code');

        $seq = 1;
        if ($lastCode && preg_match('/-(\d{3,})$/', $lastCode, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        do {
            $candidate = sprintf('%s%03d', $prefix, $seq);
            $exists = static::where('batch_code', $candidate)->exists();
            if ($exists) {
                $seq++;
            }
        } while ($exists);

        return $candidate;
    }
}
