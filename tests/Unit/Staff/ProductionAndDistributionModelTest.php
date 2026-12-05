<?php

namespace Tests\Unit\Staff;

use App\Models\Distribution;
use App\Models\DistributionDestination;
use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Menu;
use App\Models\ProductionBatch;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\WasteSurplusRecord;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class ProductionAndDistributionModelTest extends TestCase
{
    public function test_production_batch_calculates_susut_and_cost_per_portion(): void
    {
        $batch = new ProductionBatch([
            'target_porsi' => 500,
            'actual_porsi' => 480,
            'total_cost' => 4800000,
            'status' => 'ready',
        ]);

        $this->assertSame(20, $batch->susut_produksi);
        $this->assertSame(10000.0, $batch->biaya_per_porsi);
        $this->assertSame(9600.0, $batch->estimasi_biaya_per_porsi);
        $this->assertSame('Siap Distribusi', $batch->status_label);
        $this->assertSame('badge-ordered', $batch->status_badge_class);

        $pendingResult = new ProductionBatch([
            'target_porsi' => 200,
            'actual_porsi' => null,
            'total_cost' => 2000000,
            'status' => 'processing',
        ]);

        $this->assertNull($pendingResult->susut_produksi);
        $this->assertNull($pendingResult->biaya_per_porsi);
        $this->assertSame(10000.0, $pendingResult->estimasi_biaya_per_porsi);
    }

    public function test_production_batch_suggested_steps_follow_menu_category(): void
    {
        $batchSiapSantap = new ProductionBatch;
        $batchSiapSantap->setRelation('menu', new Menu(['kategori' => 'makanan_siap_santap']));
        $this->assertSame(
            ['Persiapan bahan', 'Pencucian', 'Pemasakan', 'Pengemasan'],
            $batchSiapSantap->suggested_steps
        );

        $batchPaket = new ProductionBatch;
        $batchPaket->setRelation('menu', new Menu(['kategori' => 'paket_siap_konsumsi']));
        $this->assertSame(
            ['Pemeriksaan produk', 'Pengemasan paket'],
            $batchPaket->suggested_steps
        );
    }

    public function test_recipe_formatted_id_and_deduplicated_bahan_list(): void
    {
        $recipe = new Recipe;
        $recipe->id = 5;

        $item1 = new RecipeItem;
        $item1->setRelation('material', new Material(['nama' => 'Beras']));
        $item2 = new RecipeItem;
        $item2->setRelation('material', new Material(['nama' => 'Ayam']));
        $item3 = new RecipeItem;
        $item3->setRelation('material', new Material(['nama' => 'Beras']));

        $recipe->setRelation('items', new Collection([$item1, $item2, $item3]));

        $this->assertSame('RS05', $recipe->formatted_id);
        $this->assertSame('Beras, Ayam', $recipe->bahan_list);

        $emptyRecipe = new Recipe;
        $emptyRecipe->setRelation('items', new Collection);
        $this->assertSame('-', $emptyRecipe->bahan_list);
    }

    public function test_distribution_status_labels_and_over_quota_check(): void
    {
        $destination = new DistributionDestination(['jumlah_penerima' => 150]);

        $withinQuota = new Distribution(['portions_sent' => 150, 'status' => 'sent']);
        $withinQuota->setRelation('destination', $destination);
        $this->assertFalse($withinQuota->is_over_quota);
        $this->assertSame('Dalam Pengiriman', $withinQuota->status_label);

        $overQuota = new Distribution(['portions_sent' => 160, 'status' => 'received']);
        $overQuota->setRelation('destination', $destination);
        $this->assertTrue($overQuota->is_over_quota);
        $this->assertSame('Diterima', $overQuota->status_label);
    }

    public function test_waste_surplus_record_type_labels_and_satuan(): void
    {
        $loss = new WasteSurplusRecord(['record_type' => 'PRODUCTION_LOSS']);
        $this->assertSame('Susut Olah', $loss->type_label);
        $this->assertSame('chip-type-loss', $loss->type_badge_class);
        $this->assertSame('porsi', $loss->satuan);

        $disposal = new WasteSurplusRecord(['record_type' => 'MATERIAL_DISPOSAL']);
        $lot = new MaterialLot;
        $lot->setRelation('material', new Material(['satuan' => 'kg']));
        $disposal->setRelation('lot', $lot);

        $this->assertSame('Bahan Dibuang', $disposal->type_label);
        $this->assertSame('chip-type-disposal', $disposal->type_badge_class);
        $this->assertSame('kg', $disposal->satuan);
    }
}
