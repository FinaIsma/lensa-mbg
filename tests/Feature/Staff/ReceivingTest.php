<?php

namespace Tests\Feature\Staff;

use App\Models\Material;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sppg;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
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
}
