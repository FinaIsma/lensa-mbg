<?php

namespace Tests\Feature\Staff;

use App\Models\Material;
use App\Models\Purchase;
use App\Models\Sppg;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private Sppg $sppgA;

    private Staff $staffA;

    private Supplier $supplierA;

    private Material $materialA;

    private Sppg $sppgB;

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
            'nama' => 'Kepala PO A '.uniqid(),
            'email' => 'kepala_po_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgA = Sppg::create([
            'id_user' => $kepalaA->id_user,
            'nama_sppg' => 'SPPG PO A '.uniqid(),
            'no_telepon' => '081234570001',
            'alamat_sppg' => 'Jl PO A',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffA = Staff::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Staff PO A',
            'email' => 'staff_po_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        $this->supplierA = Supplier::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Supplier PO A '.uniqid(),
            'kontak' => '08123400001',
            'alamat' => 'Alamat Sup A',
            'status' => 'active',
        ]);

        $this->materialA = Material::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'kode' => 'BRS_'.uniqid(),
            'nama' => 'Beras PO Test',
            'kategori' => 'Karbohidrat',
            'satuan' => 'kg',
            'min_stock' => 10,
            'is_active' => true,
        ]);

        $kepalaB = User::create([
            'nama' => 'Kepala PO B '.uniqid(),
            'email' => 'kepala_po_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgB = Sppg::create([
            'id_user' => $kepalaB->id_user,
            'nama_sppg' => 'SPPG PO B '.uniqid(),
            'no_telepon' => '081234570002',
            'alamat_sppg' => 'Jl PO B',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->supplierB = Supplier::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'nama' => 'Supplier PO B '.uniqid(),
            'kontak' => '08123400002',
            'alamat' => 'Alamat Sup B',
            'status' => 'active',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('staff.purchases.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_staff_can_create_order_print_and_cancel_purchase_order(): void
    {
        $storeRes = $this->actingAs($this->staffA, 'staff')->post(route('staff.purchases.store'), [
            'supplier_id' => $this->supplierA->id,
            'purchase_date' => now()->toDateString(),
            'action' => 'draft',
            'items' => [
                [
                    'material_id' => $this->materialA->id,
                    'qty_ordered' => 25,
                    'unit_price' => 14000,
                ],
            ],
        ]);

        $storeRes->assertRedirect();

        $purchase = Purchase::where('id_sppg', $this->sppgA->id_sppg)
            ->where('supplier_id', $this->supplierA->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('draft', $purchase->status);

        // Order PO
        $orderRes = $this->actingAs($this->staffA, 'staff')->post(route('staff.purchases.order', $purchase->id));
        $orderRes->assertRedirect();
        $this->assertSame('ordered', $purchase->fresh()->status);

        // Print PO
        $printRes = $this->actingAs($this->staffA, 'staff')->get(route('staff.purchases.print', $purchase->id));
        $printRes->assertStatus(200);
        $printRes->assertSee($purchase->purchase_no);
        $printRes->assertSee('Unduh PDF');

        // Export PO PDF (inline & attachment download)
        $pdfRes = $this->actingAs($this->staffA, 'staff')->get(route('staff.purchases.pdf', $purchase->id));
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline; filename=', (string) $pdfRes->headers->get('Content-Disposition'));
        $pdfBody = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBody);
        $this->assertStringEndsWith('%%EOF', trim($pdfBody));
        $this->assertStringContainsString($purchase->purchase_no, $pdfBody);
        $this->assertStringContainsString($this->materialA->nama, $pdfBody);

        $pdfDownloadRes = $this->actingAs($this->staffA, 'staff')
            ->get(route('staff.purchases.pdf', ['id' => $purchase->id, 'download' => 1]));
        $pdfDownloadRes->assertStatus(200);
        $pdfDownloadRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename=', (string) $pdfDownloadRes->headers->get('Content-Disposition'));

        // Detail JSON includes pdf_url
        $detailJson = $this->actingAs($this->staffA, 'staff')->getJson(route('staff.purchases.show', $purchase->id));
        $detailJson->assertStatus(200)
            ->assertJsonPath('pdf_url', route('staff.purchases.pdf', $purchase->id));

        // Cancel PO with reason
        $cancelRes = $this->actingAs($this->staffA, 'staff')->post(route('staff.purchases.cancel', $purchase->id), [
            'reason' => 'Perubahan jadwal pengiriman pemasok',
        ]);
        $cancelRes->assertRedirect();
        $this->assertSame('cancelled', $purchase->fresh()->status);
    }

    public function test_store_purchase_validates_missing_items(): void
    {
        $response = $this->actingAs($this->staffA, 'staff')
            ->from(route('staff.purchases.index'))
            ->post(route('staff.purchases.store'), [
                'supplier_id' => '',
                'purchase_date' => '',
                'items' => [],
            ]);

        $response->assertSessionHasErrors(['supplier_id', 'purchase_date', 'items']);
    }

    public function test_multi_tenancy_prevents_accessing_other_sppg_purchase(): void
    {
        $staffB = Staff::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'nama' => 'Staff PO B',
            'email' => 'staff_po_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        $poB = Purchase::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'supplier_id' => $this->supplierB->id,
            'created_by' => $staffB->id,
            'purchase_no' => 'PO-OTHER-'.uniqid(),
            'purchase_date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $resIndex = $this->actingAs($this->staffA, 'staff')->get(route('staff.purchases.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertDontSee($poB->purchase_no);

        $resPrint = $this->actingAs($this->staffA, 'staff')->get(route('staff.purchases.print', $poB->id));
        $resPrint->assertStatus(404);

        $resPdf = $this->actingAs($this->staffA, 'staff')->get(route('staff.purchases.pdf', $poB->id));
        $resPdf->assertStatus(404);
    }
}
