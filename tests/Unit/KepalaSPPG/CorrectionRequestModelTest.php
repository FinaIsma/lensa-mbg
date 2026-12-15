<?php

namespace Tests\Unit\KepalaSPPG;

use App\Models\CorrectionRequest;
use PHPUnit\Framework\TestCase;

class CorrectionRequestModelTest extends TestCase
{
    public function test_kode_pengajuan_uses_request_no_or_pads_id(): void
    {
        $withRequestNo = new CorrectionRequest(['request_no' => 'CR-WST-20261205-ABCD']);
        $withRequestNo->id = 42;
        $this->assertSame('CR-WST-20261205-ABCD', $withRequestNo->kode_pengajuan);

        $withoutPrefix = new CorrectionRequest(['request_no' => null]);
        $withoutPrefix->id = 7;
        $this->assertSame('CR-007', $withoutPrefix->kode_pengajuan);
    }

    public function test_kode_sppg_formats_with_three_digit_padding(): void
    {
        $cr = new CorrectionRequest(['id_sppg' => 5]);

        $this->assertSame('SPPG005', $cr->kode_sppg);
    }

    public function test_jenis_data_maps_target_table_to_module_label(): void
    {
        $this->assertSame('Produksi', (new CorrectionRequest(['target_table' => 'production_batches']))->jenis_data);
        $this->assertSame('Waste & Surplus', (new CorrectionRequest(['target_table' => 'waste_surplus_records']))->jenis_data);
        $this->assertSame('Pengadaan', (new CorrectionRequest(['target_table' => 'purchases']))->jenis_data);
        $this->assertSame('Custom table', (new CorrectionRequest(['target_table' => 'custom_table']))->jenis_data);
    }

    public function test_status_label_and_badge_class_mapping(): void
    {
        $pending = new CorrectionRequest(['status' => 'pending']);
        $this->assertSame('Belum Diverifikasi', $pending->status_label);
        $this->assertSame('badge-pending', $pending->status_badge_class);

        $approved = new CorrectionRequest(['status' => 'approved']);
        $this->assertSame('Terverifikasi', $approved->status_label);
        $this->assertSame('badge-approved', $approved->status_badge_class);

        $applied = new CorrectionRequest(['status' => 'applied']);
        $this->assertSame('Terverifikasi', $applied->status_label);
        $this->assertSame('badge-approved', $applied->status_badge_class);

        $rejected = new CorrectionRequest(['status' => 'rejected']);
        $this->assertSame('Ditolak', $rejected->status_label);
        $this->assertSame('badge-rejected', $rejected->status_badge_class);
    }

    public function test_tampil_value_formats_currency_portions_and_empty_values(): void
    {
        $currency = new CorrectionRequest([
            'field_name' => 'total_biaya',
            'old_value' => '150000',
            'new_value' => '175500',
        ]);
        $this->assertSame('Rp 150.000', $currency->tampil_old_value);
        $this->assertSame('Rp 175.500', $currency->tampil_new_value);

        $portions = new CorrectionRequest([
            'field_name' => 'actual_porsi',
            'old_value' => '1200',
            'new_value' => null,
        ]);
        $this->assertSame('1.200 porsi', $portions->tampil_old_value);
        $this->assertSame('-', $portions->tampil_new_value);
    }

    public function test_daftar_jenis_data_returns_expected_categories(): void
    {
        $list = CorrectionRequest::daftarJenisData();

        $this->assertCount(7, $list);
        $this->assertContains('Distribusi', $list);
        $this->assertContains('Waste & Surplus', $list);
    }

    public function test_field_label_and_date_value_formatting(): void
    {
        $expiry = new CorrectionRequest([
            'field_name' => 'expiry_date_input',
            'old_value' => '2026-12-20',
            'new_value' => '2026-12-25',
        ]);

        $this->assertSame('Tanggal Kedaluwarsa', $expiry->field_label);
        $this->assertSame('20-12-2026', $expiry->tampil_old_value);
        $this->assertSame('25-12-2026', $expiry->tampil_new_value);

        $qty = new CorrectionRequest(['field_name' => 'qty_received']);
        $this->assertSame('Jumlah Diterima', $qty->field_label);

        $custom = new CorrectionRequest(['field_name' => 'custom_kolom']);
        $this->assertSame('Custom Kolom', $custom->field_label);
    }
}
