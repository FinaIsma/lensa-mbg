<?php

namespace Tests\Feature\Penerima;

use App\Models\DistributionDestination;
use App\Models\Sppg;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalPublikTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['pgsql'];

    private Sppg $sppg;

    private DistributionDestination $destination;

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

        $kepala = User::create([
            'nama' => 'Kepala Publik '.uniqid(),
            'email' => 'kepala_pub_'.uniqid().'@lensa.test',
            'password' => Hash::make('password123'),
            'role' => 'kepala_sppg',
            'status' => 'aktif',
        ]);

        $this->sppg = Sppg::create([
            'id_user' => $kepala->id_user,
            'nama_sppg' => 'SPPG Publik Test '.uniqid(),
            'no_telepon' => '081234600001',
            'alamat_sppg' => 'Jl Publik No 1',
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => 'Kota Malang',
            'kecamatan' => 'Blimbing',
            'status' => 'aktif',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->destination = DistributionDestination::create([
            'id_sppg' => $this->sppg->id_sppg,
            'nama' => 'SDN Integrasi Publik '.uniqid(),
            'tipe' => 'sekolah',
            'alamat' => 'Jl Sekolah Publik No 1',
            'jumlah_penerima' => 150,
            'pic_nama' => 'Ibu Guru',
            'pic_kontak' => '081234600002',
            'is_active' => true,
        ]);
    }

    public function test_guest_can_access_public_portal_home(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertStatus(200);
        $response->assertSee('Radar Pencarian Sekolah Sasaran');
    }

    public function test_public_portal_supports_schedule_filters(): void
    {
        foreach (['today', 'yesterday', '7days'] as $jadwal) {
            $response = $this->get(route('public.home', ['jadwal' => $jadwal]));
            $response->assertStatus(200);
        }
    }

    public function test_public_portal_can_display_selected_school_result(): void
    {
        $response = $this->get(route('public.home', [
            'destination_id' => $this->destination->id,
            'jadwal' => 'today',
        ]));

        $response->assertStatus(200);
        $response->assertSee($this->destination->nama);
    }

    public function test_public_destinations_search_api_returns_json(): void
    {
        $response = $this->getJson(route('api.public.destinations', ['q' => $this->destination->nama]));

        $response->assertStatus(200);
    }

    public function test_public_sppg_profile_and_trace_routes_respond_safely(): void
    {
        $sppgRes = $this->get(route('public.sppg', ['kode' => $this->sppg->id_sppg]));
        $sppgRes->assertStatus(200);
        $sppgRes->assertSee($this->sppg->nama_sppg);

        $traceRes = $this->get(route('public.trace', ['batch_code' => 'BTH-TIDAK-ADA-999']));
        $this->assertLessThan(500, $traceRes->getStatusCode());
    }
}
