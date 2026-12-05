<?php

namespace Tests\Feature\Auth;

use App\Models\Sppg;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'pgsql');
        $app['config']->set('database.connections.pgsql.database', 'postgres');

        return $app;
    }

    /**
     * Membuat file PNG valid 1x1 tanpa membutuhkan ekstensi PHP gd.
     */
    private function fakePng(string $name): UploadedFile
    {
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($name, $pngBytes);
    }

    public function test_user_can_register_sppg_successfully(): void
    {
        Storage::fake('public');

        config(['services.supabase.key' => 'mock-supabase-key']);

        Http::fake([
            '*/storage/v1/object/*' => Http::response(['Key' => 'register/mock.png'], 200),
        ]);

        $email = 'kepala_reg_'.uniqid().'@example.com';
        $staffEmail = 'staff_reg_'.uniqid().'@example.com';

        $response = $this->post('/register', [
            'nama_lengkap' => 'Rafif Farrelsyah Fawwazka',
            'email' => $email,
            'no_telepon' => '0899755665',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'staff_nama_lengkap' => 'Staff Pendaftar Baru',
            'staff_email' => $staffEmail,
            'staff_no_telepon' => '081234567899',
            'staff_password' => 'password123',
            'staff_password_confirmation' => 'password123',
            'nama_sppg' => 'SPPG Lawang '.uniqid(),
            'alamat_sppg' => 'Jalan Bedali Lawang',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kabupaten Malang',
            'kecamatan' => 'Lawang',
            'foto_ktp' => $this->fakePng('ktp.png'),
            'foto_kantor_sppg' => $this->fakePng('kantor.png'),
            'foto_surat_resmi' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            'syarat_ketentuan' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'role' => 'kepala_sppg',
        ]);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);

        $sppg = Sppg::where('id_user', $user->id_user)->first();
        $this->assertNotNull($sppg);
        $this->assertSame('menunggu_verifikasi', $sppg->status_verifikasi);
    }

    public function test_user_cannot_register_with_duplicate_email(): void
    {
        $existingEmail = 'existing_'.uniqid().'@example.com';

        User::create([
            'nama' => 'Existing User',
            'email' => $existingEmail,
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $response = $this->post('/register', [
            'nama_lengkap' => 'Another User',
            'email' => $existingEmail,
            'no_telepon' => '0899755665',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'staff_nama_lengkap' => 'Staff Baru',
            'staff_email' => 'staff_dup_'.uniqid().'@example.com',
            'staff_no_telepon' => '081234567890',
            'staff_password' => 'password123',
            'staff_password_confirmation' => 'password123',
            'nama_sppg' => 'SPPG Malang',
            'alamat_sppg' => 'Jalan Malang',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'foto_ktp' => $this->fakePng('ktp.png'),
            'foto_kantor_sppg' => $this->fakePng('kantor.png'),
            'foto_surat_resmi' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            'syarat_ketentuan' => '1',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_check_email_api_endpoint(): void
    {
        $usedEmail = 'used_'.uniqid().'@example.com';

        User::create([
            'nama' => 'Existing User',
            'email' => $usedEmail,
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $resExists = $this->getJson('/api/check-email?email='.$usedEmail);
        $resExists->assertOk();
        $resExists->assertJson([
            'available' => false,
        ]);

        $resAvailable = $this->getJson('/api/check-email?email=available_new_'.uniqid().'@example.com');
        $resAvailable->assertOk();
        $resAvailable->assertJson([
            'available' => true,
        ]);
    }

    public function test_ajax_register_with_duplicate_email_returns_json_422(): void
    {
        $existingEmail = 'existing_ajax_'.uniqid().'@example.com';

        User::create([
            'nama' => 'Existing User',
            'email' => $existingEmail,
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $response = $this->postJson('/register', [
            'nama_lengkap' => 'Another User',
            'email' => $existingEmail,
            'no_telepon' => '0899755665',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'staff_nama_lengkap' => 'Staff Ajax',
            'staff_email' => 'staff_ajax_'.uniqid().'@example.com',
            'staff_no_telepon' => '081234567891',
            'staff_password' => 'password123',
            'staff_password_confirmation' => 'password123',
            'nama_sppg' => 'SPPG Malang',
            'alamat_sppg' => 'Jalan Malang',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Klojen',
            'foto_ktp' => $this->fakePng('ktp.png'),
            'foto_kantor_sppg' => $this->fakePng('kantor.png'),
            'foto_surat_resmi' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            'syarat_ketentuan' => '1',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }
}
