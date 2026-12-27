<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicProfileLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_and_public_profile_use_the_same_layout_with_different_permissions(): void
    {
        $skill = DB::table('terms')->insertGetId(['kind' => 'skill', 'label' => 'Example Skill', 'state' => 'active']);
        $owner = User::factory()->create([
            'state' => 'active', 'name' => 'Shared Name', 'joined_at' => now(), 'hidden' => false,
            'profile' => ['role' => 'Engineer', 'bio' => 'About me', 'city' => 'Private city', 'years' => 0, 'skill' => [$skill]],
            'share_slug' => 'sample-layout', 'share_fields' => ['name', 'role', 'bio', 'years', 'skill', 'need', 'joined'],
        ])->refresh();
        DB::table('listings')->insert(['user_id' => $owner->id, 'side' => 'need', 'kind' => 'شراكة', 'description' => 'My request']);
        $path = '/u/sample-layout';
        $public = $this->get($path)->assertOk()->assertSee('انضم للمجتمع')->assertDontSee('/files/');
        $member = $this->actingAs($owner)->get('/people/'.$owner->id)->assertOk()->assertSee('Private city');
        foreach ([$member, $public] as $page) {
            $page->assertSee('member-page.css')->assertSee('member-page.js')->assertSee('member-cover default-cover')
                ->assertSee('name-and-share')->assertSee('data-profile-share')->assertSee('أقل من سنة خبرة')
                ->assertSee('profile-body with-sidebar')->assertSee('panel cooperation need')->assertSee('My request')
                ->assertSee('panel member-bio')->assertSee('skills-panel')->assertSee('Example Skill')->assertSee('member-joined');
        }
        foreach ([$public, $this->get($path)->assertOk()] as $page) {
            $page->assertSee('<title>Shared Name · Engineer · DTC Connect</title>', false)
                ->assertDontSee('Private city')->assertDontSee('مشاهدات البروفايل')->assertDontSee('data-connect')
                ->assertDontSee('إعدادات المشاركة العامة')->assertDontSee('id="work"', false);
        }
        $owner->forceFill(['share_fields' => ['role']])->save();
        auth()->logout();
        $this->get($path)->assertOk()->assertSee('Engineer')->assertDontSee('Shared Name')
            ->assertDontSee('profile-body')->assertDontSee('My request')->assertDontSee('Example Skill');
    }
}
