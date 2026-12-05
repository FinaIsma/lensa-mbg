<?php

namespace Tests\Unit\Admin;

use App\Models\Sppg;
use App\Models\Staff;
use Tests\TestCase;

class SppgModelTest extends TestCase
{
    public function test_foto_kantor_url_returns_default_placeholder_when_empty(): void
    {
        $sppg = new Sppg(['foto_kantor_sppg' => null]);

        $this->assertStringEndsWith('/images/dapur-sppg-sample.jpg', $sppg->foto_kantor_url);
    }

    public function test_foto_kantor_url_returns_external_https_url_as_is(): void
    {
        $url = 'https://xyz.supabase.co/storage/v1/object/public/evidences/kantor.jpg';
        $sppg = new Sppg(['foto_kantor_sppg' => $url]);

        $this->assertSame($url, $sppg->foto_kantor_url);
    }

    public function test_foto_kantor_url_normalizes_storage_and_uploads_paths(): void
    {
        $sppgStorage = new Sppg(['foto_kantor_sppg' => '/storage/sppg/kantor.jpg']);
        $this->assertStringEndsWith('/storage/sppg/kantor.jpg', $sppgStorage->foto_kantor_url);

        $sppgUploads = new Sppg(['foto_kantor_sppg' => 'uploads/sppg/kantor.jpg']);
        $this->assertStringEndsWith('/uploads/sppg/kantor.jpg', $sppgUploads->foto_kantor_url);

        $sppgRelative = new Sppg(['foto_kantor_sppg' => 'sppg/kantor.jpg']);
        $this->assertStringEndsWith('/storage/sppg/kantor.jpg', $sppgRelative->foto_kantor_url);
    }

    public function test_staff_model_role_accessor_always_returns_staff(): void
    {
        $staff = new Staff(['nama' => 'Budi', 'email' => 'budi@sppg.id']);

        $this->assertSame('staff', $staff->role);
    }
}
