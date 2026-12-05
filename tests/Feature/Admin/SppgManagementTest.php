<?php

namespace Tests\Feature\Admin;

use App\Models\Sppg;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SppgManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private User $adminUser;

    private User $kepalaUser;

    private Sppg $sppg;

    private Staff $staffUser;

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
            'nama' => 'Admin SPPG Mgmt '.uniqid(),
            'email' => 'admin_sppg_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        $this->kepalaUser = User::create([
            'nama' => 'Kepala Unit '.uniqid(),
            'email' => 'kepala_unit_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppg = Sppg::create([
            'id_user' => $this->kepalaUser->id_user,
            'nama_sppg' => 'SPPG Integrasi '.uniqid(),
            'no_telepon' => '081234567891',
            'alamat_sppg' => 'Jl Integrasi No 10',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Lowokwaru',
            'status' => 'nonaktif',
            'status_verifikasi' => 'menunggu_verifikasi',
        ]);

        $this->staffUser = Staff::create([
            'id_sppg' => $this->sppg->id_sppg,
            'nama' => 'Staff Unit '.uniqid(),
            'email' => 'staff_unit_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
    }

    public function test_guest_is_redirected_to_login_from_sppg_management(): void
    {
        $response = $this->get(route('admin.sppg.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_sppg_management(): void
    {
        $resStaff = $this->actingAs($this->staffUser, 'staff')->get(route('admin.sppg.index'));
        $resStaff->assertStatus(302);

        $resKepala = $this->actingAs($this->kepalaUser, 'web')->get(route('admin.sppg.index'));
        $resKepala->assertStatus(302);
    }

    public function test_admin_can_view_sppg_management_and_search_sppg(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.sppg.index', ['search' => $this->sppg->nama_sppg]));

        $response->assertStatus(200);
        $response->assertSee($this->sppg->nama_sppg);
    }

    public function test_admin_search_with_non_matching_keyword_returns_empty_state(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.sppg.index', ['search' => 'SPPG_TIDAK_ADA_XYZ_999']));

        $response->assertStatus(200);
        $response->assertDontSee($this->sppg->nama_sppg);
    }

    public function test_admin_can_fetch_sppg_detail_json(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')
            ->getJson(route('admin.sppg.show', $this->sppg->id_sppg));

        $response->assertStatus(200);
    }

    public function test_admin_update_status_rejects_invalid_status_value(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')
            ->from(route('admin.sppg.index'))
            ->post(route('admin.sppg.updateStatus', $this->sppg->id_sppg), [
                'status' => 'status_tidak_valid',
            ]);

        $response->assertSessionHasErrors(['status']);
    }
}
