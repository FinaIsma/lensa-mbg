<?php

namespace Tests\Feature\Staff;

use App\Models\Sppg;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private Sppg $sppgA;

    private Staff $staffA;

    private Sppg $sppgB;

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
            'nama' => 'Kepala Sup A '.uniqid(),
            'email' => 'kepala_sup_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgA = Sppg::create([
            'id_user' => $kepalaA->id_user,
            'nama_sppg' => 'SPPG Sup A '.uniqid(),
            'no_telepon' => '081234560001',
            'alamat_sppg' => 'Jl Sup A',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffA = Staff::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Staff Sup A',
            'email' => 'staff_sup_a_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        $kepalaB = User::create([
            'nama' => 'Kepala Sup B '.uniqid(),
            'email' => 'kepala_sup_b_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppgB = Sppg::create([
            'id_user' => $kepalaB->id_user,
            'nama_sppg' => 'SPPG Sup B '.uniqid(),
            'no_telepon' => '081234560002',
            'alamat_sppg' => 'Jl Sup B',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('staff.suppliers.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_staff_can_create_update_and_toggle_supplier(): void
    {
        $namaBaru = 'UD Tani Makmur '.uniqid();

        $storeRes = $this->actingAs($this->staffA, 'staff')->post(route('staff.suppliers.store'), [
            'nama' => $namaBaru,
            'kontak' => '081299998888',
            'alamat' => 'Jl Pasar Besar No 5, Malang',
            'status' => 'active',
        ]);

        $storeRes->assertRedirect();
        $this->assertDatabaseHas('suppliers', [
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => $namaBaru,
            'status' => 'active',
        ]);

        $supplier = Supplier::where('id_sppg', $this->sppgA->id_sppg)->where('nama', $namaBaru)->firstOrFail();

        $updateRes = $this->actingAs($this->staffA, 'staff')->put(route('staff.suppliers.update', $supplier->id), [
            'nama' => $namaBaru.' Update',
            'kontak' => '081277776666',
            'alamat' => 'Jl Baru No 9, Malang',
            'status' => 'active',
        ]);
        $updateRes->assertRedirect();

        $toggleRes = $this->actingAs($this->staffA, 'staff')->post(route('staff.suppliers.toggle', $supplier->id));
        $toggleRes->assertRedirect();
        $this->assertSame('inactive', $supplier->fresh()->status);
    }

    public function test_store_supplier_validates_required_fields(): void
    {
        $response = $this->actingAs($this->staffA, 'staff')
            ->from(route('staff.suppliers.index'))
            ->post(route('staff.suppliers.store'), [
                'nama' => '',
                'kontak' => '',
                'alamat' => '',
                'status' => '',
            ]);

        $response->assertSessionHasErrors(['nama', 'kontak', 'alamat', 'status']);
    }

    public function test_multi_tenancy_isolates_suppliers_across_sppg(): void
    {
        $supA = Supplier::create([
            'id_sppg' => $this->sppgA->id_sppg,
            'nama' => 'Pemasok Unit A '.uniqid(),
            'kontak' => '081111111111',
            'alamat' => 'Alamat A',
            'status' => 'active',
        ]);

        $supB = Supplier::create([
            'id_sppg' => $this->sppgB->id_sppg,
            'nama' => 'Pemasok Unit B '.uniqid(),
            'kontak' => '082222222222',
            'alamat' => 'Alamat B',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->staffA, 'staff')->get(route('staff.suppliers.index'));

        $response->assertStatus(200);
        $response->assertSee($supA->nama);
        $response->assertDontSee($supB->nama);
    }
}
