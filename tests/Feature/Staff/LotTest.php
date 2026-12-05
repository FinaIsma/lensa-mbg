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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LotTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private Sppg $sppgA;

    private Staff $staffA;

    private Material $materialA;

    private Supplier $supplierA;

    private Sppg $sppgB;

    private Material $materialB;

    private Supplier $supplierB;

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
            'nama' => 'Kepala Lot A '.uniqid(),
            'email' => 'kepala_lot_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgA = Sppg::create([
            'id_user' => $kepalaA->id_user,
            'nama_sppg' => 'SPPG Lot A '.uniqid(),
            'no_telepon' => '081234590001',
            'alamat_sppg' => 'Jl Lot A',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffA = Staff::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Staff Lot A',
            'email' => 'staff_lot_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        $this->supplierA = Supplier::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Supplier Lot A',
            'kontak' => '08120000111',
            'alamat' => 'Malang',
            'status' => 'active',
        ]);

        $this->materialA = Material::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'kode' => 'LOTA_'.uniqid(),
            'nama' => 'Wortel Lot A',
            'kategori' => 'Sayur',
            'satuan' => 'kg',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $kepalaB = User::create([
            'nama' => 'Kepala Lot B '.uniqid(),
            'email' => 'kepala_lot_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgB = Sppg::create([
            'id_user' => $kepalaB->id_user,
            'nama_sppg' => 'SPPG Lot B '.uniqid(),
            'no_telepon' => '081234590002',
            'alamat_sppg' => 'Jl Lot B',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->supplierB = Supplier::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'nama' => 'Supplier Lot B',
            'kontak' => '08120000222',
            'alamat' => 'Malang',
            'status' => 'active',
        ]);

        $this->materialB = Material::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'kode' => 'LOTB_'.uniqid(),
            'nama' => 'Buncis Lot B',
            'kategori' => 'Sayur',
            'satuan' => 'kg',
            'min_stock' => 5,
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('staff.lots.index'));

        $response->assertRedirect(route('login'));
    }

    private function createReceivingItemFor(Sppg $sppg, Supplier $supplier, Material $material, int $staffId): ReceivingItem
    {
        $po = Purchase::create([
            'id_sppg' => $sppg->id_sppg,
            'supplier_id' => $supplier->id,
            'created_by' => $staffId,
            'purchase_no' => 'PO-LOT-'.uniqid(),
            'purchase_date' => now()->toDateString(),
            'status' => 'received',
        ]);

        $poItem = PurchaseItem::create([
            'purchase_id' => $po->id,
            'material_id' => $material->id,
            'qty_ordered' => 30,
            'unit_price' => 12000,
        ]);

        $receiving = Receiving::create([
            'purchase_id' => $po->id,
            'id_sppg' => $sppg->id_sppg,
            'received_by' => $staffId,
            'receiving_no' => 'RCV-LOT-'.uniqid(),
            'received_at' => now(),
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        return ReceivingItem::create([
            'receiving_id' => $receiving->id,
            'purchase_item_id' => $poItem->id,
            'material_id' => $material->id,
            'qty_received' => 30,
            'lot_number_input' => 'LOT-IN-'.uniqid(),
            'expiry_date_input' => now()->addDays(10)->toDateString(),
            'kondisi_dilaporkan' => 'baik',
        ]);
    }

    public function test_staff_can_view_lot_page_and_lookup_barcode(): void
    {
        $barcode = 'BC-A-'.uniqid();
        $rcvItemA = $this->createReceivingItemFor($this->sppgA, $this->supplierA, $this->materialA, $this->staffA->id);

        $lotA = MaterialLot::create([
            'receiving_item_id' => $rcvItemA->id,
            'id_sppg' => $this->sppgA->id_sppg,
            'material_id' => $this->materialA->id,
            'supplier_id' => $this->supplierA->id,
            'lot_number' => 'LOT-A-'.uniqid(),
            'barcode' => $barcode,
            'received_date' => now()->toDateString(),
            'expiry_date' => now()->addDays(5)->toDateString(),
            'initial_qty' => 20,
            'current_qty' => 15,
            'unit_cost' => 12000,
            'status' => 'available',
        ]);

        $indexRes = $this->actingAs($this->staffA, 'staff')->get(route('staff.lots.index', ['tab' => 'table']));
        $indexRes->assertStatus(200);
        $indexRes->assertSee($lotA->lot_number);

        $barcodeRes = $this->actingAs($this->staffA, 'staff')
            ->getJson(route('staff.lots.find-by-barcode', ['barcode' => $barcode]));
        $barcodeRes->assertStatus(200);

        $printRes = $this->actingAs($this->staffA, 'staff')->get(route('staff.lots.print', $lotA->id));
        $printRes->assertStatus(200);
    }

    public function test_multi_tenancy_isolates_lots_across_sppg(): void
    {
        $staffB = Staff::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'nama' => 'Staff Lot B',
            'email' => 'staff_lot_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
        $rcvItemB = $this->createReceivingItemFor($this->sppgB, $this->supplierB, $this->materialB, $staffB->id);

        $lotB = MaterialLot::create([
            'receiving_item_id' => $rcvItemB->id,
            'id_sppg' => $this->sppgB->id_sppg,
            'material_id' => $this->materialB->id,
            'supplier_id' => $this->supplierB->id,
            'lot_number' => 'LOT-SECRET-B-'.uniqid(),
            'barcode' => 'BC-SECRET-B-'.uniqid(),
            'received_date' => now()->toDateString(),
            'expiry_date' => now()->addDays(10)->toDateString(),
            'initial_qty' => 30,
            'current_qty' => 30,
            'unit_cost' => 10000,
            'status' => 'available',
        ]);

        $indexRes = $this->actingAs($this->staffA, 'staff')->get(route('staff.lots.index', ['tab' => 'table']));
        $indexRes->assertStatus(200);
        $indexRes->assertDontSee($lotB->lot_number);

        $barcodeRes = $this->actingAs($this->staffA, 'staff')
            ->getJson(route('staff.lots.find-by-barcode', ['barcode' => $lotB->barcode]));
        $barcodeRes->assertStatus(404);
    }
}
