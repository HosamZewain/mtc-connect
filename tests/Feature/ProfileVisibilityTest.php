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

    public function test_legacy_public_profiles_include_eligible_sections_without_a_save(): void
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
        $this->get($path)->assertOk()->assertSee('Meeting-confirmed')->assertSee('Work-members')->assertSee('Approved-pending')
            ->assertDontSee('Meeting-waiting')->assertDontSee('Work-contacts')->assertDontSee('Work-hidden');
        $this->get($url)->assertOk();
        $this->assertSame(['name'], $owner->refresh()->share_fields);
        $this->actingAs($owner)->get('/people/'.$owner->id)->assertSee('التسجيلات المؤكدة ظاهرة للعامة')
            ->assertDontSee('احفظ المشاركة العامة من جديد');
        $this->get('/profile/work')->assertSee('الأعمال المتاحة للأعضاء هتظهر كمان على رابطك العام');
        $this->actingAs($owner)->get('/settings')->assertSee('مع النشر العام هتظهر تلقائيًا')
            ->assertDontSee('name="fields[]" value="companies"', false)->assertDontSee('name="fields[]" value="works"', false);
        $this->actingAs($owner)->post('/settings/sharing', [
            'enabled' => 1, 'fields' => ['name'],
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
        $this->actingAs($owner)->post('/settings/sharing', [])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($path)->assertNotFound();
        $this->get($url)->assertNotFound();
    }

    public function test_legacy_links_are_unavailable_without_active_public_sharing(): void
    {
        foreach ([['active', false, null], ['active', false, []], ['active', true, ['name']], ['suspended', false, ['name']], ['pending', false, ['name']]] as $i => [$state, $hidden, $fields]) {
            $owner = User::factory()->create([
                'state' => $state, 'hidden' => $hidden, 'share_slug' => 'inactive-'.$i, 'share_fields' => $fields,
            ]);
            $this->assertSame([], PublicProfile::data($owner));
            $this->get('/u/inactive-'.$i)->assertNotFound();
            $this->get('/u/inactive-'.$i.'/logo-'.str_repeat('0', 20).'.jpg')->assertNotFound();
        }
    }

    public function test_company_logo_follows_only_the_current_public_snapshot(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create([
            'state' => 'active', 'hidden' => false, 'share_slug' => 'logos', 'share_fields' => ['name'],
        ]);
        $logo = "people/$owner->id/companies/current.png";
        $draft = "people/$owner->id/companies/next.png";
        $other = 'people/99999/companies/other.png';
        foreach ([$logo, $draft, $other] as $image) {
            Storage::disk('local')->put($image, file_get_contents(public_path('assets/icon-192.png')));
        }
        $id = DB::table('companies')->insertGetId([
            'user_id' => $owner->id, 'state' => 'pending',
            'published' => json_encode(['name' => 'Approved brand', 'logo' => $logo]),
            'pending' => json_encode(['name' => 'New brand', 'logo' => $draft]),
        ]);
        $url = PublicProfile::imageUrl($owner, 'logo', $logo);
        $next = PublicProfile::imageUrl($owner, 'logo', $draft);
        $this->get($url)->assertOk();
        $this->assertSame(['name'], $owner->refresh()->share_fields);
        $this->get('/u/logos')->assertOk()->assertSee($url)->assertSee('Approved brand')
            ->assertDontSee($logo)->assertDontSee($next)->assertDontSee('New brand');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($next)->assertNotFound();
        DB::table('companies')->where('id', $id)->update(['published' => json_encode(['name' => 'New brand', 'logo' => $draft])]);
        $this->get($url)->assertNotFound();
        $this->get($next)->assertOk();
        DB::table('companies')->where('id', $id)->update(['state' => 'archived']);
        $this->get($next)->assertNotFound();
        DB::table('companies')->where('id', $id)->update(['state' => 'published', 'published' => json_encode(['name' => 'Brand', 'logo' => $other])]);
        $this->get(PublicProfile::imageUrl($owner, 'logo', $other))->assertNotFound();
        $this->get('/u/logos')->assertOk()->assertSee('company-mark')->assertDontSee('logo-');
    }

    public function test_only_published_opportunity_summaries_are_public(): void
    {
        $owner = User::factory()->create([
            'state' => 'active', 'hidden' => false, 'share_slug' => 'sample', 'share_fields' => ['name'], 'profile' => ['role' => 'Engineer'],
        ]);
        $other = User::factory()->create(['state' => 'active', 'hidden' => false]);
        foreach (['published', 'closed', 'pending', 'other'] as $state) {
            DB::table('opportunities')->insert([
                'user_id' => $state === 'other' ? $other->id : $owner->id,
                'state' => $state === 'other' ? 'published' : $state,
                'published_at' => now(),
                'published' => json_encode(['title' => 'Listing-'.$state, 'kind' => 'توظيف', 'payment' => 'paid', 'description' => 'Internal notes']),
                'pending' => json_encode(['title' => 'Unreviewed']),
            ]);
        }
        $this->get('/u/sample')->assertOk()->assertSee('Listing-published')->assertDontSee('Engineer')
            ->assertDontSee('Listing-closed')->assertDontSee('Unreviewed');
        $this->actingAs($owner)->get('/people/'.$owner->id)->assertOk()->assertDontSee('أقسام عندك مش ظاهرة')
            ->assertSee('data-section="member-opportunities"', false);
        $this->get('/people/'.$owner->id.'?preview=1')->assertDontSee('أقسام عندك مش ظاهرة');
        $this->post('/settings/sharing', ['enabled' => 1, 'fields' => ['role']])->assertSessionHasNoErrors();
        auth()->logout();
        $response = $this->get('/u/sample')->assertOk()->assertSee('data-section="member-opportunities"', false)
            ->assertSee('id="member-opportunities"', false)->assertSee('Listing-published')
            ->assertDontSee('Listing-closed')->assertDontSee('Listing-pending')->assertDontSee('Listing-other')
            ->assertDontSee('Unreviewed')->assertDontSee('Internal notes')->assertDontSee('/opportunities/')
            ->assertDontSee('أقسام عندك مش ظاهرة')->assertDontSee($owner->name);
        $this->assertSame(['title', 'kind', 'payment', 'published_at'], array_keys($response->viewData('profile')['opportunities']->sole()));
        DB::table('opportunities')->where('user_id', $owner->id)->where('state', 'published')->update(['state' => 'closed']);
        $this->get('/u/sample')->assertOk()->assertDontSee('Listing-published')->assertDontSee('member-opportunities');
    }
}
