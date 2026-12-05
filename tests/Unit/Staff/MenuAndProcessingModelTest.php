<?php

namespace Tests\Unit\Staff;

use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\MaterialUsage;
use App\Models\Menu;
use App\Models\PreDistributionCheck;
use App\Models\ProcessingStep;
use App\Models\Staff;
use Carbon\Carbon;
use Tests\TestCase;

class MenuAndProcessingModelTest extends TestCase
{
    public function test_menu_kategori_label_and_formatted_id(): void
    {
        $menu = new Menu(['kategori' => 'makanan_siap_santap']);
        $menu->id = 3;

        $this->assertSame('Makanan Siap Santap', $menu->kategori_label);
        $this->assertSame('MN03', $menu->formatted_id);

        $menuPaket = new Menu(['kategori' => 'paket_siap_konsumsi']);
        $this->assertSame('Paket Siap Konsumsi', $menuPaket->kategori_label);

        $menuOlah = new Menu(['kategori' => 'pangan_siap_olah']);
        $this->assertSame('Pangan Siap Olah', $menuOlah->kategori_label);

        $menuEmpty = new Menu(['kategori' => null]);
        $this->assertSame('-', $menuEmpty->kategori_label);
    }

    public function test_processing_step_calculates_human_duration_and_status_labels(): void
    {
        $shortStep = new ProcessingStep([
            'started_at' => Carbon::create(2026, 12, 5, 7, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 5, 7, 45, 0),
            'status' => 'done',
        ]);

        $this->assertSame('45 menit', $shortStep->duration_human);
        $this->assertSame('Selesai', $shortStep->status_label);
        $this->assertSame('badge-received', $shortStep->status_badge_class);

        $longStep = new ProcessingStep([
            'started_at' => Carbon::create(2026, 12, 5, 6, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 5, 8, 15, 0),
            'status' => 'in_progress',
        ]);

        $this->assertSame('2 jam 15 mnt', $longStep->duration_human);
        $this->assertSame('Sedang Berjalan', $longStep->status_label);
        $this->assertSame('badge-ordered', $longStep->status_badge_class);

        $unfinishedStep = new ProcessingStep([
            'started_at' => Carbon::create(2026, 12, 5, 6, 0, 0),
            'ended_at' => null,
            'status' => 'in_progress',
        ]);

        $this->assertNull($unfinishedStep->duration_human);
    }

    public function test_pre_distribution_check_nutritionist_name_and_form_type_labels(): void
    {
        $custom = new PreDistributionCheck([
            'nutritionist_name' => 'dr. Sari Gizi',
            'form_type' => 'uji_sampel_rutin',
        ]);
        $this->assertSame('dr. Sari Gizi', $custom->effective_nutritionist_name);
        $this->assertSame('Uji Sampel Rutin', $custom->form_type_label);

        $fromStaff = new PreDistributionCheck([
            'nutritionist_name' => null,
            'form_type' => 'makanan_siap_santap',
        ]);
        $fromStaff->setRelation('nutritionist', new Staff(['nama' => 'Ahli Gizi Rina']));
        $this->assertSame('Ahli Gizi Rina', $fromStaff->effective_nutritionist_name);
        $this->assertSame('Makanan Siap Santap', $fromStaff->form_type_label);

        $fallback = new PreDistributionCheck(['nutritionist_name' => null]);
        $fallback->setRelation('nutritionist', null);
        $this->assertSame('Tenaga Gizi', $fallback->effective_nutritionist_name);

        $this->assertCount(6, PreDistributionCheck::DEFAULT_PHYSICAL_MATRIX);
    }

    public function test_material_usage_row_cost_uses_snapshot_or_lot_cost_fallback(): void
    {
        $material = new Material(['nama' => 'Beras', 'satuan' => 'kg']);
        $lot = new MaterialLot(['unit_cost' => 14000]);
        $lot->setRelation('material', $material);

        $usageWithSnapshot = new MaterialUsage([
            'qty_used' => 10.5,
            'unit_cost_snapshot' => 15000,
        ]);
        $usageWithSnapshot->setRelation('lot', $lot);

        $this->assertSame(157500.0, $usageWithSnapshot->row_cost);
        $this->assertSame('Beras', $usageWithSnapshot->material?->nama);

        $usageDraft = new MaterialUsage([
            'qty_used' => 5,
            'unit_cost_snapshot' => null,
        ]);
        $usageDraft->setRelation('lot', $lot);

        $this->assertSame(70000.0, $usageDraft->row_cost);
    }
}
