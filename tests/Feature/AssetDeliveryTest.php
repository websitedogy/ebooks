<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class AssetDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_assets_use_the_configured_cdn_origin(): void
    {
        config()->set('app.asset_url', 'https://cdn.example.test');
        Vite::useHotFile(storage_path('framework/testing/missing-vite-hot-file'));

        $this->get('/')
            ->assertOk()
            ->assertSee('https://cdn.example.test/downloads/logo.webp', false)
            ->assertSee('https://cdn.example.test/build/assets/app-', false);
    }

    public function test_optimized_logo_is_available_with_the_original_png_fallback(): void
    {
        $webpPath = public_path('downloads/logo.webp');

        $this->assertFileExists($webpPath);
        $this->assertFileExists(public_path('downloads/logo.png'));
        $this->assertLessThan(20000, filesize($webpPath));
        $this->assertSame('image/webp', mime_content_type($webpPath));
    }
}
