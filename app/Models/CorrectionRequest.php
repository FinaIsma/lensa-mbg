<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CorrectionRequest extends Model
{
    protected $table = 'correction_requests';

    protected $primaryKey = 'id';

    public const JENIS_DATA = [
        'distributions' => 'Distribusi',
        'distribution_destinations' => 'Distribusi',
        'production_batches' => 'Produksi',
        'materials' => 'Produksi',
        'material_usages' => 'Produksi',
        'processing_steps' => 'Produksi',
        'pre_distribution_checks' => 'Produksi',
        'menus' => 'Menu',
        'recipes' => 'Menu',
        'recipe_items' => 'Menu',
        'receivings' => 'Penerimaan',
        'receiving_items' => 'Penerimaan',
        'purchases' => 'Pengadaan',
        'purchase_items' => 'Pengadaan',
        'material_lots' => 'Stok',
        'stock_movements' => 'Stok',
        'waste_surplus_records' => 'Waste & Surplus',
    ];

    public const FIELD_LABELS = [
        'qty_received' => 'Jumlah Diterima',
        'expiry_date_input' => 'Tanggal Kedaluwarsa',
        'lot_number_input' => 'Nomor Lot Kemasan',
        'kondisi_dilaporkan' => 'Kondisi Fisik',
        'received_at' => 'Waktu Terima',
        'status' => 'Status',
        'target_porsi' => 'Target Porsi',
        'actual_porsi' => 'Porsi Aktual',
    ];

    protected $fillable = [
        'id_sppg',
        'requested_by',
        'reviewed_by',
        'request_no',
        'target_table',
        'target_id',
        'field_name',
        'old_value',
        'new_value',
        'reason',
        'status',
        'requested_at',
        'reviewed_at',
        'review_note',
        'applied_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'applied_at' => 'datetime',
    ];

    public function sppg(): BelongsTo
    {
        return $this->belongsTo(Sppg::class, 'id_sppg', 'id_sppg');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'requested_by', 'id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'requested_by', 'id');
    }

    public function getRequesterNameAttribute(): string
    {
        if ($this->relationLoaded('requester') && $this->requester) {
            return $this->requester->nama;
        }

        if ($this->requester) {
            return $this->requester->nama;
        }

        $fallbackUser = User::find($this->requested_by);

        return $fallbackUser?->nama ?? '-';
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'id_user');
    }

    public function evidences()
    {
        return $this->hasMany(Evidence::class, 'evidenceable_id', 'id')
            ->where('evidenceable_type', 'correction_requests');
    }

    public function auditTrails()
    {
        return $this->hasMany(AuditTrail::class, 'correction_request_id', 'id');
    }

    // Scopes
    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $q;
        }
        $like = '%'.$kata.'%';

        return $q->where(function (Builder $w) use ($like) {
            $w->where('request_no', 'ilike', $like)
                ->orWhere('field_name', 'ilike', $like)
                ->orWhere('reason', 'ilike', $like)
                ->orWhereHas('sppg', fn ($sq) => $sq->where('nama_sppg', 'ilike', $like))
                ->orWhereHas('requester', fn ($uq) => $uq->where('nama', 'ilike', $like));
        });
    }

    public function scopeSppgFilter(Builder $q, ?string $idSppg): Builder
    {
        if (! $idSppg) {
            return $q;
        }

        return $q->where('id_sppg', $idSppg);
    }

    public function scopeJenisData(Builder $q, ?string $jenis): Builder
    {
        if (! $jenis) {
            return $q;
        }
        $tables = array_keys(array_filter(self::JENIS_DATA, fn ($val) => strcasecmp($val, $jenis) === 0));

        return $q->whereIn('target_table', $tables ?: ['-']);
    }

    public function scopeStatusFilter(Builder $q, ?string $status): Builder
    {
        if (! $status) {
            return $q;
        }

        return match (strtolower($status)) {
            'pending', 'belum diverifikasi', 'menunggu review' => $q->where('status', 'pending'),
            'approved', 'terverifikasi', 'disetujui' => $q->whereIn('status', ['approved', 'applied']),
            'rejected', 'ditolak' => $q->where('status', 'rejected'),
            default => $q->where('status', $status),
        };
    }

    public function scopeRentang(Builder $q, ?string $dari, ?string $sampai): Builder
    {
        if ($dari) {
            $q->where('requested_at', '>=', Carbon::parse($dari)->startOfDay());
        }
        if ($sampai) {
            $q->where('requested_at', '<=', Carbon::parse($sampai)->endOfDay());
        }

        return $q;
    }

    // Accessors
    public function getKodePengajuanAttribute(): string
    {
        if ($this->request_no && str_starts_with($this->request_no, 'CR-')) {
            return $this->request_no;
        }

        return 'CR-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function getKodeSppgAttribute(): string
    {
        return 'SPPG'.str_pad((string) $this->id_sppg, 3, '0', STR_PAD_LEFT);
    }

    public function getJenisDataAttribute(): string
    {
        return self::JENIS_DATA[$this->target_table] ?? ucfirst(str_replace('_', ' ', $this->target_table));
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Belum Diverifikasi',
            'approved', 'applied' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'badge-pending',
            'approved', 'applied' => 'badge-approved',
            'rejected' => 'badge-rejected',
            default => 'badge-default',
        };
    }

    public function getTampilOldValueAttribute(): string
    {
        return $this->formatNilai($this->old_value);
    }

    public function getTampilNewValueAttribute(): string
    {
        return $this->formatNilai($this->new_value);
    }

    public function getFieldLabelAttribute(): string
    {
        if (isset(self::FIELD_LABELS[$this->field_name])) {
            return self::FIELD_LABELS[$this->field_name];
        }

        return ucwords(str_replace('_', ' ', (string) $this->field_name));
    }

    public function getTargetDataDisplayAttribute(): string
    {
        return $this->target_data_code ?? $this->kode_pengajuan;
    }

    private function formatNilai(?string $val): string
    {
        if ($val === null || $val === '') {
            return '-';
        }
        $valTrim = trim($val);
        if (str_starts_with($valTrim, 'Rp') || str_starts_with($valTrim, 'rp')) {
            return $valTrim;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valTrim)) {
            try {
                return Carbon::parse($valTrim)->format('d-m-Y');
            } catch (\Throwable) {
                return $valTrim;
            }
        }
        if (is_numeric($valTrim)) {
            $num = (float) $valTrim;
            if ($num >= 1000) {
                $field = strtolower($this->field_name ?? '');
                if (preg_match('/(nominal|harga|total|biaya|nilai|cost|price|budget|dana|porsi|portion)/i', $field)) {
                    if (str_contains($field, 'porsi') || str_contains($field, 'portion')) {
                        return number_format($num, 0, ',', '.').' porsi';
                    }

                    return 'Rp '.number_format($num, 0, ',', '.');
                }
            }
        }

        return (string) $val;
    }

    public static function daftarJenisData(): array
    {
        return ['Distribusi', 'Produksi', 'Penerimaan', 'Pengadaan', 'Stok', 'Waste & Surplus', 'Menu'];
    }

    public static function lengkapiKodeTarget(Collection $items): void
    {
        $grouped = $items->groupBy('target_table');
        $resolved = [];

        foreach ($grouped as $table => $subItems) {
            $ids = $subItems->pluck('target_id')->unique()->filter()->all();
            if (empty($ids)) {
                continue;
            }

            try {
                if ($table === 'receivings') {
                    $rows = DB::table('receivings')->whereIn('id', $ids)->select('id', 'receiving_no as code')->get();
                } elseif ($table === 'receiving_items') {
                    $rows = DB::table('receiving_items as ri')
                        ->join('receivings as r', 'r.id', '=', 'ri.receiving_id')
                        ->whereIn('ri.id', $ids)->select('ri.id', 'r.receiving_no as code')->get();
                } elseif ($table === 'production_batches') {
                    $rows = DB::table('production_batches')->whereIn('id', $ids)->select('id', 'batch_code as code')->get();
                } elseif ($table === 'material_usages') {
                    $rows = DB::table('material_usages as mu')
                        ->join('production_batches as pb', 'pb.id', '=', 'mu.production_batch_id')
                        ->whereIn('mu.id', $ids)->select('mu.id', 'pb.batch_code as code')->get();
                } elseif ($table === 'processing_steps') {
                    $rows = DB::table('processing_steps as ps')
                        ->join('production_batches as pb', 'pb.id', '=', 'ps.production_batch_id')
                        ->whereIn('ps.id', $ids)->select('ps.id', 'pb.batch_code as code')->get();
                } elseif ($table === 'pre_distribution_checks') {
                    $rows = DB::table('pre_distribution_checks as pdc')
                        ->join('production_batches as pb', 'pb.id', '=', 'pdc.production_batch_id')
                        ->whereIn('pdc.id', $ids)->select('pdc.id', 'pb.batch_code as code')->get();
                } elseif ($table === 'purchases') {
                    $rows = DB::table('purchases')->whereIn('id', $ids)->select('id', 'purchase_no as code')->get();
                } elseif ($table === 'purchase_items') {
                    $rows = DB::table('purchase_items as pi')
                        ->join('purchases as p', 'p.id', '=', 'pi.purchase_id')
                        ->whereIn('pi.id', $ids)->select('pi.id', 'p.purchase_no as code')->get();
                } elseif ($table === 'material_lots') {
                    $rows = DB::table('material_lots')->whereIn('id', $ids)
                        ->select('id', DB::raw("COALESCE(lot_number, barcode, 'LOT' || LPAD(id::text, 4, '0')) as code"))->get();
                } elseif ($table === 'stock_movements') {
                    $rows = DB::table('stock_movements')->whereIn('id', $ids)
                        ->select('id', DB::raw("'MOV' || LPAD(id::text, 4, '0') as code"))->get();
                } elseif ($table === 'distributions') {
                    $rows = DB::table('distributions')->whereIn('id', $ids)
                        ->select('id', DB::raw("'DIS' || LPAD(id::text, 4, '0') as code"))->get();
                } elseif ($table === 'distribution_destinations') {
                    $rows = DB::table('distribution_destinations')->whereIn('id', $ids)
                        ->select('id', DB::raw("'DST' || LPAD(id::text, 3, '0') as code"))->get();
                } elseif ($table === 'waste_surplus_records') {
                    $rows = DB::table('waste_surplus_records')->whereIn('id', $ids)
                        ->select('id', DB::raw("'WST' || LPAD(id::text, 4, '0') as code"))->get();
                } elseif ($table === 'menus') {
                    $rows = DB::table('menus')->whereIn('id', $ids)
                        ->select('id', DB::raw("'MNU' || LPAD(id::text, 3, '0') as code"))->get();
                } elseif ($table === 'recipes') {
                    $rows = DB::table('recipes')->whereIn('id', $ids)
                        ->select('id', DB::raw("'RCP' || LPAD(id::text, 3, '0') as code"))->get();
                } elseif ($table === 'recipe_items') {
                    $rows = DB::table('recipe_items as ri')
                        ->join('recipes as r', 'r.id', '=', 'ri.recipe_id')
                        ->whereIn('ri.id', $ids)->select('ri.id', DB::raw("'RCP' || LPAD(r.id::text, 3, '0') as code"))->get();
                } elseif ($table === 'materials') {
                    $rows = DB::table('materials')->whereIn('id', $ids)
                        ->select('id', DB::raw("COALESCE(kode, 'MAT' || LPAD(id::text, 3, '0')) as code"))->get();
                } elseif ($table === 'suppliers') {
                    $rows = DB::table('suppliers')->whereIn('id', $ids)
                        ->select('id', DB::raw("'SUP' || LPAD(id::text, 3, '0') as code"))->get();
                } else {
                    $rows = collect();
                }

                foreach ($rows as $r) {
                    $resolved[$table.':'.$r->id] = $r->code;
                }
            } catch (\Throwable) {
                // Keep default
            }
        }

        $items->each(function (CorrectionRequest $item) use ($resolved) {
            $item->target_data_code = $resolved[$item->target_table.':'.$item->target_id] ?? $item->kode_pengajuan;
        });
    }
}
