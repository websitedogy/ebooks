<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdSenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdSenseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ads_txt_returns_a_documented_placeholder_until_a_valid_publisher_id_is_configured(): void
    {
        config()->set('adsense.publisher_id', '');

        $this->get('/ads.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# Set ADSENSE_PUBLISHER_ID to your real Google publisher ID before serving ads.')
            ->assertDontSee('google.com, pub-');
    }

    public function test_ads_txt_uses_the_configured_real_publisher_id_in_google_format(): void
    {
        $publisherId = app(AdSenseService::class)->publisherId();
        if ($publisherId === null) {
            $this->markTestSkipped('Set ADSENSE_PUBLISHER_ID to a real Google publisher ID to test the seller record.');
        }

        $this->get('/ads.txt')
            ->assertOk()
            ->assertSeeText("google.com, {$publisherId}, DIRECT, f08c47fec0942fa0");
    }

    public function test_invalid_publisher_ids_never_enable_or_publish_ads(): void
    {
        config()->set('adsense.enabled', true);
        config()->set('adsense.publisher_id', 'not-configured');
        config()->set('adsense.auto_ads_enabled', true);

        $adsense = app(AdSenseService::class);
        $this->assertNull($adsense->publisherId());
        $this->assertFalse($adsense->publicConfig()['enabled']);
        $this->assertFalse($adsense->publicConfig()['script_enabled']);
        $this->assertStringNotContainsString('google.com, pub-', $adsense->adsTxt());
    }

    public function test_ads_script_is_not_loaded_when_adsense_is_disabled(): void
    {
        config()->set('adsense.enabled', false);
        config()->set('adsense.auto_ads_enabled', false);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('pagead2.googlesyndication.com/pagead/js/adsbygoogle.js')
            ->assertDontSee('AdSense development placeholder')
            ->assertDontSee('adsense-placeholder')
            ->assertDontSee('home_middle · slot not configured');

        $this->assertArrayNotHasKey('development_placeholders', app(AdSenseService::class)->publicConfig());
    }

    public function test_manual_ads_load_the_public_script_once_with_a_real_publisher_and_slot(): void
    {
        $adsense = app(AdSenseService::class);
        $publisherId = $adsense->publisherId();
        $slots = $adsense->publicConfig()['slots'];

        if ($publisherId === null || $slots === []) {
            $this->markTestSkipped('Configure a real Google publisher ID and at least one real ad slot to test manual ad loading.');
        }

        config()->set('adsense.enabled', true);
        config()->set('adsense.auto_ads_enabled', false);

        $response = $this->get('/')->assertOk();
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'pagead2.googlesyndication.com/pagead/js/adsbygoogle.js'),
        );
        $response->assertSee('client=ca-'.$publisherId, false);
    }

    public function test_auto_ads_do_not_load_on_a_content_poor_homepage(): void
    {
        if (app(AdSenseService::class)->publisherId() === null) {
            $this->markTestSkipped('Set ADSENSE_PUBLISHER_ID to a real Google publisher ID to test Auto Ads page gating.');
        }

        config()->set('adsense.enabled', true);
        config()->set('adsense.auto_ads_enabled', true);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('pagead2.googlesyndication.com/pagead/js/adsbygoogle.js');
    }

    public function test_invalid_manual_slot_ids_are_ignored(): void
    {
        config()->set('adsense.enabled', true);
        config()->set('adsense.auto_ads_enabled', false);
        config()->set('adsense.slots', [
            'listing_top' => 'invalid-slot',
        ]);

        $manualConfig = app(AdSenseService::class)->publicConfig();
        $this->assertFalse($manualConfig['script_enabled']);
        $this->assertSame([], $manualConfig['slots']);
    }

    public function test_auto_ads_suppresses_manual_units_when_a_real_publisher_is_configured(): void
    {
        if (app(AdSenseService::class)->publisherId() === null) {
            $this->markTestSkipped('Set ADSENSE_PUBLISHER_ID to a real Google publisher ID to test Auto Ads configuration.');
        }

        config()->set('adsense.enabled', true);
        config()->set('adsense.auto_ads_enabled', false);
        $manualConfig = app(AdSenseService::class)->publicConfig();
        $this->assertTrue($manualConfig['manual_ads_enabled']);

        config()->set('adsense.auto_ads_enabled', true);
        $autoConfig = app(AdSenseService::class)->publicConfig();
        $this->assertTrue($autoConfig['script_enabled']);
        $this->assertTrue($autoConfig['auto_ads_enabled']);
        $this->assertFalse($autoConfig['manual_ads_enabled']);
    }

    public function test_ad_script_is_not_added_to_the_admin_dashboard(): void
    {
        config()->set('adsense.enabled', true);
        if (app(AdSenseService::class)->publisherId() === null) {
            $this->markTestSkipped('Set ADSENSE_PUBLISHER_ID to a real Google publisher ID to verify admin script exclusion.');
        }
        config()->set('adsense.auto_ads_enabled', true);

        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->get('/admin/publisher-settings')->assertOk();

        $this->assertStringNotContainsString('pagead2.googlesyndication.com/pagead/js/adsbygoogle.js', $response->getContent());
    }
}
