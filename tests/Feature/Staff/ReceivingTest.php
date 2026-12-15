<?php

namespace Tests\Feature\Staff;

use App\Models\Material;
use App\Models\MaterialLot;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Receiving;
use App\Models\ReceivingItem;
use App\Models\Sppg;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReceivingTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private Sppg $sppgA;

    private Staff $staffA;

    private Purchase $purchaseA;

    private PurchaseItem $purchaseItemA;

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'pgsql');
        $app['config']->set('database.connections.pgsql.database', 'postgres');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $kepalaA = User::create([
            'nama' => 'Kepala Rcv A '.uniqid(),
            'email' => 'kepala_rcv_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgA = Sppg::create([
            'id_user' => $kepalaA->id_user,
            'nama_sppg' => 'SPPG Rcv A '.uniqid(),
            'no_telepon' => '081234580001',
            'alamat_sppg' => 'Jl Rcv A',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffA = Staff::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Staff Rcv A',
            'email' => 'staff_rcv_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        $supplier = Supplier::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Supplier Rcv '.uniqid(),
            'kontak' => '081234580009',
            'alamat' => 'Malang',
            'status' => 'active',
        ]);

        $material = Material::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'kode' => 'RCV_'.uniqid(),
            'nama' => 'Ayam Fillet Rcv Test',
            'kategori' => 'Protein',
            'satuan' => 'kg',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->purchaseA = Purchase::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'supplier_id' => $supplier->id,
            'created_by' => $this->staffA->id,
            'purchase_no' => 'PO-RCV-'.uniqid(),
            'purchase_date' => now()->toDateString(),
            'status' => 'ordered',
        ]);

        $this->purchaseItemA = PurchaseItem::create([
            'purchase_id' => $this->purchaseA->id,
            'material_id' => $material->id,
            'qty_ordered' => 10,
            'unit_price' => 35000,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('staff.receivings.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_staff_can_view_receivings_and_fetch_po_items_json(): void
    {
        $indexRes = $this->actingAs($this->staffA, 'staff')->get(route('staff.receivings.index'));
        $indexRes->assertStatus(200);

        $itemsRes = $this->actingAs($this->staffA, 'staff')
            ->getJson(route('staff.receivings.po-items', $this->purchaseA->id));
        $itemsRes->assertStatus(200);
    }

    public function test_confirm_receiving_requires_evidence_photo(): void
    {
        $response = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.store'), [
                'purchase_id' => $this->purchaseA->id,
                'received_at' => now()->toDateTimeString(),
                'action' => 'confirm',
                'items' => [
                    [
                        'purchase_item_id' => $this->purchaseItemA->id,
                        'qty_received' => 10,
                        'expiry_date_input' => now()->addDays(10)->toDateString(),
                        'condition_note' => 'Baik',
                    ],
                ],
            ]);

        $response->assertStatus(422);
    }

    public function test_staff_can_request_correction_on_confirmed_receiving(): void
    {
        Storage::fake('public');

        [$receiving, $rItem, $lot] = $this->createConfirmedReceiving(6.0, 6.0);

        $showJson = $this->actingAs($this->staffA, 'staff')
            ->getJson(route('staff.receivings.show', ['id' => $receiving->id, 'format' => 'json']));
        $showJson->assertStatus(200)
            ->assertJsonPath('receiving.can_request_correction', true)
            ->assertJsonPath('items.0.id', $rItem->id);

        $res = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $receiving->id), [
                'target_table' => 'receiving_items',
                'target_id' => $rItem->id,
                'field_name' => 'qty_received',
                'new_value' => '8',
                'reason' => 'Hasil timbang ulang di gudang menunjukkan 8 kg',
                'evidence_file' => UploadedFile::fake()->image('timbangan.jpg'),
            ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('correction_requests', [
            'id_sppg' => $this->sppgA->id_sppg,
            'requested_by' => $this->staffA->id,
            'target_table' => 'receiving_items',
            'target_id' => $rItem->id,
            'field_name' => 'qty_received',
            'old_value' => '6',
            'new_value' => '8',
            'status' => 'pending',
        ]);

        $crId = $res->json('correction_request_id');
        $this->assertDatabaseHas('evidences', [
            'evidenceable_type' => 'correction_requests',
            'evidenceable_id' => $crId,
        ]);

        $this->assertDatabaseHas('audit_trails', [
            'correction_request_id' => $crId,
            'action' => 'correction_request',
            'auditable_type' => 'receiving_items',
            'auditable_id' => $rItem->id,
        ]);
    }

    public function test_draft_receiving_cannot_submit_correction_request(): void
    {
        $receiving = Receiving::create([
            'purchase_id' => $this->purchaseA->id,
            'id_sppg' => $this->sppgA->id_sppg,
            'received_by' => $this->staffA->id,
            'receiving_no' => 'RCV-DRAFT-'.uniqid(),
            'received_at' => now(),
            'status' => 'draft',
            'is_locked' => false,
        ]);

        $rItem = ReceivingItem::create([
            'receiving_id' => $receiving->id,
            'purchase_item_id' => $this->purchaseItemA->id,
            'material_id' => $this->purchaseItemA->material_id,
            'qty_received' => 5,
            'expiry_date_input' => now()->addDays(10)->toDateString(),
            'kondisi_dilaporkan' => 'Segar',
        ]);

        $res = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $receiving->id), [
                'target_table' => 'receiving_items',
                'target_id' => $rItem->id,
                'field_name' => 'qty_received',
                'new_value' => '7',
                'reason' => 'Coba koreksi saat masih draft',
            ]);

        $res->assertStatus(422);
        $this->assertDatabaseMissing('correction_requests', [
            'target_table' => 'receiving_items',
            'target_id' => $rItem->id,
        ]);
    }

    public function test_correction_request_validates_qty_bounds_and_duplicate_pending(): void
    {
        [$receiving, $rItem, $lot] = $this->createConfirmedReceiving(6.0, 2.0);

        // Melebihi batas PO (qty_ordered = 10)
        $overPoRes = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $receiving->id), [
                'target_table' => 'receiving_items',
                'target_id' => $rItem->id,
                'field_name' => 'qty_received',
                'new_value' => '15',
                'reason' => 'Coba melebihi qty dipesan PO',
            ]);
        $overPoRes->assertStatus(422);

        // Kurang dari stok yang sudah terpakai (terpakai 6 - 2 = 4)
        $belowUsedRes = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $receiving->id), [
                'target_table' => 'receiving_items',
                'target_id' => $rItem->id,
                'field_name' => 'qty_received',
                'new_value' => '3',
                'reason' => 'Coba ubah qty di bawah pemakaian produksi',
            ]);
        $belowUsedRes->assertStatus(422);

        // Pengajuan pertama expiry_date_input sukses
        $newExpiry = now()->addDays(15)->toDateString();
        $firstRes = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $receiving->id), [
                'target_table' => 'receiving_items',
                'target_id' => $rItem->id,
                'field_name' => 'expiry_date_input',
                'new_value' => $newExpiry,
                'reason' => 'Salah input tanggal expired pada kemasan',
            ]);
        $firstRes->assertStatus(200);

        // Duplikat pending pada field yang sama ditolak
        $dupRes = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $receiving->id), [
                'target_table' => 'receiving_items',
                'target_id' => $rItem->id,
                'field_name' => 'expiry_date_input',
                'new_value' => now()->addDays(20)->toDateString(),
                'reason' => 'Pengajuan ganda sebelum ditinjau kepala',
            ]);
        $dupRes->assertStatus(422);
    }

    public function test_multi_tenancy_prevents_requesting_correction_on_other_sppg_receiving(): void
    {
        $kepalaB = User::create([
            'nama' => 'Kepala Rcv B '.uniqid(),
            'email' => 'kepala_rcv_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);
        $sppgB = Sppg::create([
            'id_user' => $kepalaB->id_user,
            'nama_sppg' => 'SPPG Rcv B '.uniqid(),
            'no_telepon' => '081234580099',
            'alamat_sppg' => 'Jl Rcv B',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);
        $staffB = Staff::create([
            'id_sppg' => $sppgB->id_sppg,
            'nama' => 'Staff Rcv B',
            'email' => 'staff_rcv_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
        $supplierB = Supplier::create([
            'id_sppg' => $sppgB->id_sppg,
            'nama' => 'Supplier B '.uniqid(),
            'kontak' => '081234580098',
            'alamat' => 'Malang',
            'status' => 'active',
        ]);
        $materialB = Material::create([
            'id_sppg' => $sppgB->id_sppg,
            'kode' => 'RCVB_'.uniqid(),
            'nama' => 'Telur B',
            'kategori' => 'Protein',
            'satuan' => 'kg',
            'min_stock' => 5,
            'is_active' => true,
        ]);
        $poB = Purchase::create([
            'id_sppg' => $sppgB->id_sppg,
            'supplier_id' => $supplierB->id,
            'created_by' => $staffB->id,
            'purchase_no' => 'PO-RCVB-'.uniqid(),
            'purchase_date' => now()->toDateString(),
            'status' => 'received',
        ]);
        $poItemB = PurchaseItem::create([
            'purchase_id' => $poB->id,
            'material_id' => $materialB->id,
            'qty_ordered' => 10,
            'unit_price' => 25000,
        ]);
        $rcvB = Receiving::create([
            'purchase_id' => $poB->id,
            'id_sppg' => $sppgB->id_sppg,
            'received_by' => $staffB->id,
            'receiving_no' => 'RCV-B-'.uniqid(),
            'received_at' => now(),
            'status' => 'confirmed',
            'is_locked' => true,
            'confirmed_at' => now(),
        ]);
        $itemB = ReceivingItem::create([
            'receiving_id' => $rcvB->id,
            'purchase_item_id' => $poItemB->id,
            'material_id' => $materialB->id,
            'qty_received' => 10,
            'expiry_date_input' => now()->addDays(7)->toDateString(),
            'kondisi_dilaporkan' => 'Segar',
        ]);

        $res = $this->actingAs($this->staffA, 'staff')
            ->postJson(route('staff.receivings.koreksi', $rcvB->id), [
                'target_table' => 'receiving_items',
                'target_id' => $itemB->id,
                'field_name' => 'qty_received',
                'new_value' => '8',
                'reason' => 'Coba akses penerimaan unit SPPG lain',
            ]);

        $res->assertStatus(404);
    }

    /**
     * @return array{0: Receiving, 1: ReceivingItem, 2: MaterialLot}
     */
    private function createConfirmedReceiving(float $initialQty, float $currentQty): array
    {
        $receiving = Receiving::create([
            'purchase_id' => $this->purchaseA->id,
            'id_sppg' => $this->sppgA->id_sppg,
            'received_by' => $this->staffA->id,
            'receiving_no' => 'RCV-CONF-'.uniqid(),
            'received_at' => now()->subHour(),
            'status' => 'confirmed',
            'is_locked' => true,
            'confirmed_at' => now()->subHour(),
        ]);

        $rItem = ReceivingItem::create([
            'receiving_id' => $receiving->id,
            'purchase_item_id' => $this->purchaseItemA->id,
            'material_id' => $this->purchaseItemA->material_id,
            'qty_received' => $initialQty,
            'lot_number_input' => 'LOT-TST-'.uniqid(),
            'expiry_date_input' => now()->addDays(10)->toDateString(),
            'kondisi_dilaporkan' => 'Segar, Dingin',
        ]);

        $lot = MaterialLot::create([
            'receiving_item_id' => $rItem->id,
            'material_id' => $this->purchaseItemA->material_id,
            'supplier_id' => $this->purchaseA->supplier_id,
            'id_sppg' => $this->sppgA->id_sppg,
            'lot_number' => $rItem->lot_number_input,
            'barcode' => 'LOT-BAR-'.uniqid(),
            'received_date' => now()->toDateString(),
            'expiry_date' => $rItem->expiry_date_input,
            'initial_qty' => $initialQty,
            'current_qty' => $currentQty,
            'unit_cost' => $this->purchaseItemA->unit_price,
            'status' => $currentQty > 0 ? 'available' : 'depleted',
            'is_locked' => true,
        ]);

        $this->purchaseA->update(['status' => 'received_partial']);

        return [$receiving, $rItem, $lot];
    }
}
