<?php

namespace Tests\Feature;

use App\Models\Evidence;
use App\Services\SupabaseStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupabaseStorageTest extends TestCase
{
    public function test_can_upload_evidence_to_supabase_bucket(): void
    {
        config([
            'services.supabase.url' => 'https://test-project.supabase.co',
            'services.supabase.key' => 'test-api-key',
            'services.supabase.evidence_bucket' => 'evidences',
        ]);

        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/*' => Http::response(['Key' => 'evidences/hasil/test_portion.png'], 200),
        ]);

        $service = app(SupabaseStorageService::class);
        $fakeFile = UploadedFile::fake()->createWithContent('test_portion.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        $url = $service->uploadEvidence($fakeFile, 'hasil');

        $this->assertNotEmpty($url);

        $evidence = new Evidence([
            'file_path' => $url,
            'file_type' => 'image/png',
            'is_public' => true,
        ]);

        $this->assertSame($url, $evidence->url);
    }
}
