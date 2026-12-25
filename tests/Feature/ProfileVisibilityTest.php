<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PublicProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_sections_are_explicit_and_revocable_and_never_include_private_records(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create([
            'state' => 'active', 'hidden' => false, 'name' => 'Member', 'share_slug' => 'sample',
            'share_fields' => ['name'],
        ]);
        foreach (['confirmed', 'waiting', 'maybe', 'declined'] as $state) {
            $id = DB::table('events')->insertGetId([
                'author' => $owner->id, 'state' => 'published', 'title' => 'Meeting-'.$state,
                'starts' => now()->addDay(), 'ends' => now()->addDays(2), 'place' => 'Venue', 'description' => 'Test',
            ]);
            DB::table('rsvps')->insert(['event_id' => $id, 'user_id' => $owner->id, 'state' => $state]);
        }
        foreach (['members', 'contacts', 'hidden'] as $access) {
            $image = "people/$owner->id/work/$access.png";
            Storage::disk('local')->put($image, file_get_contents(public_path('assets/icon-192.png')));
            DB::table('portfolio_items')->insert(compact('image', 'access') + [
                'user_id' => $owner->id, 'title' => 'Work-'.$access, 'revision' => (string) \Illuminate\Support\Str::uuid(),
            ]);
        }
        foreach (['pending', 'archived'] as $state) {
            DB::table('companies')->insert([
                'user_id' => $owner->id, 'state' => $state, 'pending' => json_encode(['name' => 'Draft company']),
                'published' => json_encode(['name' => 'Approved-'.$state, 'specialties' => ['Design'], 'phone' => 'secret-company-phone']),
            ]);
        }
        $path = '/u/sample';
        $url = PublicProfile::imageUrl($owner, 'work', "people/$owner->id/work/members.png");
        $this->get($path)->assertOk()->assertDontSee('Meeting-confirmed')->assertDontSee('Work-members')->assertDontSee('Approved-pending');
        $this->get($url)->assertNotFound();
        $this->actingAs($owner)->post('/settings/sharing', [
            'enabled' => 1, 'fields' => ['name', 'registrations', 'works', 'companies'],
        ])->assertSessionHasNoErrors();
        $this->get('/people/'.$owner->id.'?preview=1')->assertSee('Meeting-confirmed')->assertDontSee('Meeting-waiting');
        auth()->logout();
        $this->get($path)->assertOk()->assertSeeInOrder(['Meeting-confirmed', 'Work-members', 'Approved-pending'])
            ->assertDontSee('Meeting-waiting')->assertDontSee('Meeting-declined')->assertDontSee('Meeting-maybe')
            ->assertDontSee('Work-hidden')->assertDontSee('Work-contacts')->assertDontSee('Draft company')
            ->assertDontSee('Approved-archived')->assertDontSee('secret-company-phone')->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(PublicProfile::imageUrl($owner, 'work', $image))->assertNotFound();
        DB::table('portfolio_items')->where('access', 'members')->update(['access' => 'contacts']);
        $this->get($url)->assertNotFound();
        $owner->refresh()->forceFill(['share_fields' => ['name']])->save();
        $this->get($path)->assertDontSee('Meeting-confirmed')->assertDontSee('Approved-pending');
    }
}
