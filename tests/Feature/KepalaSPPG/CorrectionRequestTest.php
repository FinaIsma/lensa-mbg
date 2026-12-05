<?php

namespace Tests\Feature\KepalaSPPG;

use App\Models\CorrectionRequest;
use App\Models\Sppg;
use App\Models\Staff;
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
}
