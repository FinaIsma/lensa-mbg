<?php

namespace Tests\Feature\KepalaSPPG;

use App\Models\Sppg;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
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
            'nama' => 'Admin Dash '.uniqid(),
            'email' => 'admin_dash_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        $this->kepalaUser = User::create([
            'nama' => 'Kepala Dash '.uniqid(),
            'email' => 'kepala_dash_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppg = Sppg::create([
            'id_user' => $this->kepalaUser->id_user,
            'nama_sppg' => 'SPPG Kepala Dash '.uniqid(),
            'no_telepon' => '081234567892',
            'alamat_sppg' => 'Jl Kepala Dash',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Sukun',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffUser = Staff::create([
            'id_sppg' => $this->sppg->id_sppg,
            'nama' => 'Staff Dash '.uniqid(),
            'email' => 'staff_dash_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('sppg.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_non_kepala_roles_cannot_access_kepala_dashboard(): void
    {
        $resAdmin = $this->actingAs($this->adminUser, 'web')->get(route('sppg.dashboard'));
        $resAdmin->assertStatus(302);

        $resStaff = $this->actingAs($this->staffUser, 'staff')->get(route('sppg.dashboard'));
        $resStaff->assertStatus(302);
    }

    public function test_kepala_sppg_can_view_dashboard(): void
    {
        $response = $this->actingAs($this->kepalaUser, 'web')->get(route('sppg.dashboard'));

        $response->assertStatus(200);
        $response->assertSee($this->sppg->nama_sppg);
    }
}
