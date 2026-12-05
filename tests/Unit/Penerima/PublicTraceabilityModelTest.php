<?php

namespace Tests\Unit\Penerima;

use App\Models\DistributionDestination;
use App\Models\Evidence;
use App\Models\ProcessingStep;
use App\Models\ProductionBatch;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class PublicTraceabilityModelTest extends TestCase
{
    public function test_evidence_url_resolves_empty_external_and_local_paths(): void
    {
        $empty = new Evidence(['file_path' => '']);
        $this->assertSame('', $empty->url);

        $externalUrl = 'https://cdn.supabase.co/storage/v1/object/public/evidences/foto.jpg';
        $external = new Evidence(['file_path' => $externalUrl]);
        $this->assertSame($externalUrl, $external->url);

        $local = new Evidence(['file_path' => 'evidences/batch/foto.png']);
        $this->assertStringEndsWith('/storage/evidences/batch/foto.png', $local->url);
    }

    public function test_distribution_destination_tipe_label_mapping(): void
    {
        $this->assertSame('Sekolah', (new DistributionDestination(['tipe' => 'sekolah']))->tipe_label);
        $this->assertSame('Sekolah', (new DistributionDestination(['tipe' => 'SEKOLAH']))->tipe_label);
        $this->assertSame('Posyandu', (new DistributionDestination(['tipe' => 'posyandu']))->tipe_label);
        $this->assertSame('Lainnya', (new DistributionDestination(['tipe' => 'panti']))->tipe_label);
    }

    public function test_production_batch_essential_steps_status_requires_done_and_evidence_photos(): void
    {
        $photo = new Evidence(['file_path' => 'https://cdn.example.com/step.jpg']);

        $stepPersiapan = new ProcessingStep(['step_name' => 'Persiapan bahan & Pencucian', 'status' => 'done']);
        $stepPersiapan->id = 1;
        $stepPersiapan->setRelation('evidences', new Collection([$photo]));

        $stepPemasakan = new ProcessingStep(['step_name' => 'Pemasakan Menu Utama', 'status' => 'done']);
        $stepPemasakan->id = 2;
        $stepPemasakan->setRelation('evidences', new Collection([$photo]));

        $stepPengemasanNoPhoto = new ProcessingStep(['step_name' => 'Pengemasan Ompreng', 'status' => 'done']);
        $stepPengemasanNoPhoto->id = 3;
        $stepPengemasanNoPhoto->setRelation('evidences', new Collection);

        $incompleteBatch = new ProductionBatch;
        $incompleteBatch->setRelation('processingSteps', new Collection([
            $stepPersiapan,
            $stepPemasakan,
            $stepPengemasanNoPhoto,
        ]));

        $incompleteStatus = $incompleteBatch->essential_steps_status;
        $this->assertTrue($incompleteStatus['persiapan']['is_complete']);
        $this->assertTrue($incompleteStatus['pemasakan']['is_complete']);
        $this->assertFalse($incompleteStatus['pengemasan']['is_complete']);
        $this->assertFalse($incompleteStatus['all_complete']);

        // Setelah pengemasan punya foto dokumentasi, semua tahap wajib terpenuhi
        $stepPengemasanNoPhoto->setRelation('evidences', new Collection([$photo]));
        $completeStatus = $incompleteBatch->essential_steps_status;
        $this->assertTrue($completeStatus['pengemasan']['is_complete']);
        $this->assertTrue($completeStatus['all_complete']);
    }
}
