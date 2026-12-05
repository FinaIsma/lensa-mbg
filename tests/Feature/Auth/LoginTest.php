<?php

namespace Tests\Feature\Auth;

use App\Models\Sppg;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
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
            'nama' => 'Admin Test '.uniqid(),
            'email' => 'admin_test_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        $this->kepalaUser = User::create([
            'nama' => 'Kepala Test '.uniqid(),
            'email' => 'kepala_test_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppg = Sppg::create([
            'id_user' => $this->kepalaUser->id_user,
            'nama_sppg' => 'SPPG Login Test '.uniqid(),
            'no_telepon' => '081234567890',
            'alamat_sppg' => 'Jl Test Login No 1',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->staffUser = Staff::create([
            'id_sppg' => $this->sppg->id_sppg,
            'nama' => 'Staff Test '.uniqid(),
            'email' => 'staff_test_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'status' => 'aktif',
        ]);
    }

    public function test_guest_can_view_login_page(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Masuk Ke Lensa MBG');
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $response = $this->post(route('login.process'), [
            'role' => 'admin',
            'email' => $this->adminUser->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->adminUser, 'web');
    }

    public function test_kepala_sppg_can_login_with_valid_credentials(): void
    {
        $response = $this->post(route('login.process'), [
            'role' => 'sppg',
            'email' => $this->kepalaUser->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('sppg.dashboard'));
        $this->assertAuthenticatedAs($this->kepalaUser, 'web');
    }

    public function test_staff_sppg_can_login_with_valid_credentials(): void
    {
        $response = $this->post(route('login.process'), [
            'role' => 'sppg',
            'email' => $this->staffUser->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($this->staffUser, 'staff');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $response = $this->from(route('login'))->post(route('login.process'), [
            'role' => 'admin',
            'email' => $this->adminUser->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_login_validates_empty_fields(): void
    {
        $response = $this->from(route('login'))->post(route('login.process'), [
            'role' => 'admin',
            'email' => '',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->get(route('login'));

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_logout_terminates_session_and_redirects_to_login(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_check_email_api_returns_expected_contract(): void
    {
        $resExisting = $this->getJson(route('api.check-email', ['email' => $this->adminUser->email]));
        $resExisting->assertStatus(200);

        $resAvailable = $this->getJson(route('api.check-email', ['email' => 'belum_ada_'.uniqid().'@lensa.test']));
        $resAvailable->assertStatus(200);
    }
}
