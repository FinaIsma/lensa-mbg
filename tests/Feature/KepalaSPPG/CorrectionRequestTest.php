<?php

namespace Tests\Feature\KepalaSPPG;

use App\Models\CorrectionRequest;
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

class CorrectionRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private User $adminUser;

    private User $kepalaA;

    private Sppg $sppgA;

    private Staff $staffA;

    private User $kepalaB;

    private Sppg $sppgB;

    private Staff $staffB;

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

        $this->adminUser = User::create([
            'nama' => 'Admin CR '.uniqid(),
            'email' => 'admin_cr_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        $this->kepalaA = User::create([
            'nama' => 'Kepala CR A '.uniqid(),
            'email' => 'kepala_cra_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgA = Sppg::create([
            'id_user' => $this->kepalaA->id_user,
            'nama_sppg' => 'SPPG CR A '.uniqid(),
            'no_telepon' => '081200000001',
            'alamat_sppg' => 'Jl CR A',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffA = Staff::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Staff CR A',
            'email' => 'staff_cra_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        $this->kepalaB = User::create([
            'nama' => 'Kepala CR B '.uniqid(),
            'email' => 'kepala_crb_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgB = Sppg::create([
            'id_user' => $this->kepalaB->id_user,
            'nama_sppg' => 'SPPG CR B '.uniqid(),
            'no_telepon' => '081200000002',
            'alamat_sppg' => 'Jl CR B',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffB = Staff::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'nama' => 'Staff CR B',
            'email' => 'staff_crb_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('sppg.correction'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_and_staff_cannot_access_kepala_correction_requests(): void
    {
        $resAdmin = $this->actingAs($this->adminUser, 'web')->get(route('sppg.correction'));
        $resAdmin->assertStatus(302);

        $resStaff = $this->actingAs($this->staffA, 'staff')->get(route('sppg.correction'));
        $resStaff->assertStatus(302);
    }

    public function test_kepala_sppg_only_sees_correction_requests_for_own_sppg(): void
    {
        $reasonA = 'Alasan Koreksi Unit A '.uniqid();
        $reasonB = 'Alasan Koreksi Unit B '.uniqid();

        CorrectionRequest::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'request_no' => 'CR-A-'.uniqid(),
            'target_table' => 'waste_surplus_records',
            'target_id' => 999901,
            'field_name' => 'quantity',
            'old_value' => '10',
            'new_value' => '8',
            'reason' => $reasonA,
            'status' => 'pending',
            'requested_by' => $this->staffA->id,
            'requested_at' => now(),
        ]);

        CorrectionRequest::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'request_no' => 'CR-B-'.uniqid(),
            'target_table' => 'waste_surplus_records',
            'target_id' => 999902,
            'field_name' => 'quantity',
            'old_value' => '12',
            'new_value' => '9',
            'reason' => $reasonB,
            'status' => 'pending',
            'requested_by' => $this->staffB->id,
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($this->kepalaA, 'web')->get(route('sppg.correction'));

        $response->assertStatus(200);
        $response->assertSee($reasonA);
        $response->assertDontSee($reasonB);
    }

    public function test_kepala_sppg_can_reject_own_correction_request(): void
    {
        $cr = CorrectionRequest::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'request_no' => 'CR-R-'.uniqid(),
            'target_table' => 'waste_surplus_records',
            'target_id' => 999903,
            'field_name' => 'quantity',
            'old_value' => '5',
            'new_value' => '3',
            'reason' => 'Alasan Pengajuan '.uniqid(),
            'status' => 'pending',
            'requested_by' => $this->staffA->id,
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($this->kepalaA, 'web')
            ->from(route('sppg.correction'))
            ->post(route('sppg.correction.reject', $cr->id), [
                'note' => 'Bukti koreksi belum lengkap.',
            ]);

        $response->assertRedirect(route('sppg.correction'));
        $response->assertSessionHas('success');

        $cr->refresh();
        $this->assertSame('rejected', $cr->status);
        $this->assertSame('Bukti koreksi belum lengkap.', $cr->review_note);
    }

    public function test_kepala_sppg_cannot_reject_other_sppg_correction_request(): void
    {
        $crB = CorrectionRequest::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'request_no' => 'CR-X-'.uniqid(),
            'target_table' => 'waste_surplus_records',
            'target_id' => 999904,
            'field_name' => 'quantity',
            'old_value' => '7',
            'new_value' => '4',
            'reason' => 'Alasan Unit B '.uniqid(),
            'status' => 'pending',
            'requested_by' => $this->staffB->id,
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($this->kepalaA, 'web')
            ->post(route('sppg.correction.reject', $crB->id), [
                'note' => 'Coba tolak unit lain',
            ]);

        $response->assertStatus(403);
    }

    public function test_kepala_sppg_approving_receiving_qty_correction_applies_to_item_lot_movement_and_po(): void
    {
        [$purchase, $receiving, $rItem, $lot] = $this->createConfirmedReceivingFixture(6.0, 6.0, 10.0);

        $cr = CorrectionRequest::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'request_no' => 'CR-RCV-QTY-'.uniqid(),
            'target_table' => 'receiving_items',
            'target_id' => $rItem->id,
            'field_name' => 'qty_received',
            'old_value' => '6',
            'new_value' => '10',
            'reason' => 'Timbangan ulang gudang menunjukkan penerimaan lengkap 10 kg',
            'status' => 'pending',
            'requested_by' => $this->staffA->id,
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($this->kepalaA, 'web')
            ->from(route('sppg.correction'))
            ->post(route('sppg.correction.approve', $cr->id));

        $response->assertRedirect(route('sppg.correction'));
        $response->assertSessionHas('success');

        $cr->refresh();
        $this->assertSame('applied', $cr->status);
        $this->assertNotNull($cr->applied_at);

        $rItem->refresh();
        $this->assertSame(10.0, (float) $rItem->qty_received);

        $lot->refresh();
        $this->assertSame(10.0, (float) $lot->initial_qty);
        $this->assertSame(10.0, (float) $lot->current_qty);

        $this->assertDatabaseHas('stock_movements', [
            'material_lot_id' => $lot->id,
            'movement_type' => 'CORRECTION_IN',
            'direction' => 'IN',
            'qty' => 4,
            'reference_type' => 'correction_requests',
            'reference_id' => $cr->id,
        ]);

        $this->assertSame('received', $purchase->fresh()->status);

        $this->assertDatabaseHas('audit_trails', [
            'correction_request_id' => $cr->id,
            'action' => 'correction_approve',
            'auditable_type' => 'receiving_items',
            'auditable_id' => $rItem->id,
        ]);
        $this->assertDatabaseHas('audit_trails', [
            'correction_request_id' => $cr->id,
            'action' => 'correction_apply',
            'auditable_type' => 'receiving_items',
            'auditable_id' => $rItem->id,
        ]);
    }

    public function test_kepala_sppg_approving_receiving_expiry_correction_updates_item_and_lot(): void
    {
        [$purchase, $receiving, $rItem, $lot] = $this->createConfirmedReceivingFixture(5.0, 5.0, 10.0);
        $newExpiry = now()->addDays(21)->toDateString();

        $cr = CorrectionRequest::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'request_no' => 'CR-RCV-EXP-'.uniqid(),
            'target_table' => 'receiving_items',
            'target_id' => $rItem->id,
            'field_name' => 'expiry_date_input',
            'old_value' => $rItem->expiry_date_input->format('Y-m-d'),
            'new_value' => $newExpiry,
            'reason' => 'Tanggal kedaluwarsa pada label kemasan adalah 21 hari ke depan',
            'status' => 'pending',
            'requested_by' => $this->staffA->id,
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($this->kepalaA, 'web')
            ->from(route('sppg.correction'))
            ->post(route('sppg.correction.approve', $cr->id));

        $response->assertRedirect(route('sppg.correction'));
        $response->assertSessionHas('success');

        $this->assertSame('applied', $cr->fresh()->status);
        $this->assertSame($newExpiry, $rItem->fresh()->expiry_date_input->format('Y-m-d'));
        $this->assertSame($newExpiry, $lot->fresh()->expiry_date->format('Y-m-d'));
    }

    public function test_kepala_sppg_cannot_approve_qty_reduction_when_lot_stock_already_consumed(): void
    {
        [$purchase, $receiving, $rItem, $lot] = $this->createConfirmedReceivingFixture(10.0, 3.0, 10.0);

        $cr = CorrectionRequest::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'request_no' => 'CR-RCV-ERR-'.uniqid(),
            'target_table' => 'receiving_items',
            'target_id' => $rItem->id,
            'field_name' => 'qty_received',
            'old_value' => '10',
            'new_value' => '5',
            'reason' => 'Pengurangan melebihi sisa stok lot',
            'status' => 'pending',
            'requested_by' => $this->staffA->id,
            'requested_at' => now(),
        ]);

        $response = $this->actingAs($this->kepalaA, 'web')
            ->from(route('sppg.correction'))
            ->post(route('sppg.correction.approve', $cr->id));

        $response->assertRedirect(route('sppg.correction'));
        $response->assertSessionHas('error');

        $this->assertSame('pending', $cr->fresh()->status);
        $this->assertSame(10.0, (float) $rItem->fresh()->qty_received);
    }

    /**
     * @return array{0: Purchase, 1: Receiving, 2: ReceivingItem, 3: MaterialLot}
     */
    private function createConfirmedReceivingFixture(float $initialQty, float $currentQty, float $qtyOrdered): array
    {
        $supplier = Supplier::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Supplier CR '.uniqid(),
            'kontak' => '081234000088',
            'alamat' => 'Malang',
            'status' => 'active',
        ]);

        $material = Material::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'kode' => 'CRMAT_'.uniqid(),
            'nama' => 'Beras CR '.uniqid(),
            'kategori' => 'Karbohidrat',
            'satuan' => 'kg',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $purchase = Purchase::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'supplier_id' => $supplier->id,
            'created_by' => $this->staffA->id,
            'purchase_no' => 'PO-CR-'.uniqid(),
            'purchase_date' => now()->toDateString(),
            'status' => 'received_partial',
        ]);

        $purchaseItem = PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'material_id' => $material->id,
            'qty_ordered' => $qtyOrdered,
            'unit_price' => 14000,
        ]);

        $receiving = Receiving::create([
            'purchase_id' => $purchase->id,
            'id_sppg' => $this->sppgA->id_sppg,
            'received_by' => $this->staffA->id,
            'receiving_no' => 'RCV-CR-'.uniqid(),
            'received_at' => now()->subHour(),
            'status' => 'confirmed',
            'is_locked' => true,
            'confirmed_at' => now()->subHour(),
        ]);

        $expiry = now()->addDays(14)->toDateString();
        $rItem = ReceivingItem::create([
            'receiving_id' => $receiving->id,
            'purchase_item_id' => $purchaseItem->id,
            'material_id' => $material->id,
            'qty_received' => $initialQty,
            'lot_number_input' => 'LOT-CR-'.uniqid(),
            'expiry_date_input' => $expiry,
            'kondisi_dilaporkan' => 'Segar',
        ]);

        $lot = MaterialLot::create([
            'receiving_item_id' => $rItem->id,
            'material_id' => $material->id,
            'supplier_id' => $supplier->id,
            'id_sppg' => $this->sppgA->id_sppg,
            'lot_number' => $rItem->lot_number_input,
            'barcode' => 'BAR-CR-'.uniqid(),
            'received_date' => now()->toDateString(),
            'expiry_date' => $expiry,
            'initial_qty' => $initialQty,
            'current_qty' => $currentQty,
            'unit_cost' => 14000,
            'status' => $currentQty > 0 ? 'available' : 'depleted',
            'is_locked' => true,
        ]);

        return [$purchase, $receiving, $rItem, $lot];
    }
}
