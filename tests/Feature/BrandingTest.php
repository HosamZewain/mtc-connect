<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_admin_surfaces_share_the_delta_identity(): void
    {
        foreach (['/', '/events', '/register', '/login'] as $path) {
            $this->get($path)->assertOk()->assertSee('DTC Connect')->assertSee('Delta Tech Community')
                ->assertSee('alt="DTC"', false)->assertDontSee('MTC Connect')->assertDontSee('Mansoura Tech Community');
        }
        $this->get('/')->assertSee('مجتمع الدلتا')->assertSee('share-community.jpg?v=dtc1')
            ->assertSee('property="og:site_name" content="DTC Connect"', false);
        $admin = User::factory()->create(['super' => true, 'state' => 'active']);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('إدارة DTC Connect')->assertSee('alt="DTC"', false);
    }

    public function test_installation_and_offline_assets_match_the_current_brand(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('DTC Connect', $manifest['name']);
        $this->assertSame('DTC Connect', $manifest['short_name']);
        $this->assertSame('/', $manifest['id']);
        $worker = file_get_contents(public_path('sw.js'));
        foreach ($manifest['icons'] as $icon) {
            $this->assertStringContainsString($icon['src'], $worker);
            [$w, $h] = getimagesize(public_path(parse_url($icon['src'], PHP_URL_PATH)));
            $this->assertSame($icon['sizes'], $w.'x'.$h);
        }
        $this->assertStringContainsString('DTC Connect', $worker);
        $this->assertStringContainsString('DTC Connect', file_get_contents(public_path('offline.html')));
    }
}
