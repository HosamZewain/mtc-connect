<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Membership;
use App\Support\PublicProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublishingAudienceTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $state = 'draft'): User
    {
        $person = User::factory()->create([
            'state' => $state, 'hidden' => false, 'name' => 'Test Author', 'whatsapp' => '+201012345678',
            'joined_at' => $state === 'active' ? now() : null,
            'profile' => ['role' => 'Example role', 'bio' => 'Example bio', 'city' => 'Private city'],
        ])->refresh();
        DB::table('listings')->insert(['user_id' => $person->id, 'side' => 'need', 'kind' => 'شراكة', 'description' => 'Members listing']);

        return $person;
    }

    private function publish(User $user, string $audience, array $options = [])
    {
        $revision = $this->actingAs($user->refresh())->get('/profile?tab=review')->assertOk()
            ->assertDontSee('name="public_fields[]" value="registrations"', false)->assertSee('مع النشر العام هتظهر تلقائيًا')
            ->assertSee('لأعضاء الموقع فقط')->assertSee('نشر عام')->viewData('revision');

        return $this->post('/profile/publish', $options + compact('revision', 'audience') + [
            'previous_audience' => $user->shareUrl() ? 'public' : 'members',
            'public_fields' => PublicProfile::PROFESSIONAL_FIELDS, 'consent' => '1', 'membership_mode' => 'automatic', 'visibility' => 'visible',
        ]);
    }

    public function test_first_publication_and_switching_back_to_members_only(): void
    {
        $admin = User::factory()->create(['state' => 'active', 'super' => true]);
        $this->actingAs($admin)->post('/admin/members/mode', ['mode' => 'automatic'])->assertSessionHasNoErrors();
        $person = $this->person();
        $this->actingAs($person)->get('/profile?tab=review')->assertSee('value="public" required checked', false);
        $this->publish($person, 'public', ['consent' => 0])->assertSessionHasErrors('consent');
        $this->publish($person, 'invalid')->assertSessionHasErrors('audience');
        $this->publish($person, 'public', ['public_fields' => ['name', 'whatsapp']])->assertSessionHasErrors('public_fields.1');
        $this->publish($person, 'public', ['public_fields' => []])->assertSessionHasErrors('public_fields');
        $this->publish($person, 'public', ['slug' => 'Bad URL'])->assertSessionHasErrors('slug');
        $this->assertNull($person->refresh()->shareUrl());
        $this->publish($person, 'public')->assertSessionHasNoErrors()->assertRedirect('/people/'.$person->id);
        $url = $person->refresh()->shareUrl();
        $this->assertNotNull($url);
        $this->assertSame(PublicProfile::withSections(PublicProfile::PROFESSIONAL_FIELDS), $person->share_fields);
        $this->assertFalse($person->share_featured);
        $this->assertFalse($person->share_indexed);
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Test Author')->assertSee('Example bio')
            ->assertDontSee('Private city')->assertDontSee('Members listing')->assertDontSee($person->email)->assertDontSee($person->whatsapp);
        $this->publish($person, 'members')->assertSessionHasNoErrors();
        $this->assertNull($person->refresh()->shareUrl());
        $this->get($url)->assertNotFound();
        $members = $this->person();
        $this->publish($members, 'members')->assertSessionHasNoErrors();
        $this->assertSame('active', $members->refresh()->state);
        $this->assertNull($members->shareUrl());
    }

    public function test_manual_approval_is_required_and_revision_clears_previous_intent(): void
    {
        $admin = User::factory()->create(['state' => 'active', 'super' => true]);
        foreach (['active', 'revise', 'rejected'] as $decision) {
            $person = $this->person();
            $this->publish($person, 'public', ['membership_mode' => 'manual', 'public_fields' => ['role'], 'slug' => 'profile-'.$decision])->assertRedirect('/status');
            $this->assertSame('pending', $person->refresh()->state);
            $this->assertNull($person->share_fields);
            $this->assertNull($person->shareUrl());
            $this->get('/status')->assertSee('اخترت النشر العام');
            auth()->logout();
            $this->get('/u/profile-'.$decision)->assertNotFound();
            $this->actingAs($admin);
            DB::transaction(fn () => Membership::decide($admin, $person, $decision, 'Review'));
            $this->assertSame($decision === 'active', (bool) $person->refresh()->shareUrl());
            $this->assertArrayNotHasKey('public_on_approval', $person->profile);
            if ($decision === 'active') {
                $this->assertSame(PublicProfile::withSections(['role']), $person->share_fields);
                $this->assertSame(url('/u/profile-active'), $person->shareUrl());
                auth()->logout();
                $this->get('/u/profile-active')->assertOk()->assertSee('Example role')->assertDontSee('Example bio');
            }
        }
    }

    public function test_manual_approval_preserves_members_only_choice(): void
    {
        $admin = User::factory()->create(['state' => 'active', 'super' => true]);
        $person = $this->person();
        $this->publish($person, 'members', ['membership_mode' => 'manual', 'slug' => 'ignored'])->assertRedirect('/status');
        $this->actingAs($admin);
        DB::transaction(fn () => Membership::decide($admin, $person->refresh(), 'active', null));
        $this->assertSame('active', $person->refresh()->state);
        $this->assertNull($person->share_slug);
        $this->assertNull($person->shareUrl());
        $this->actingAs($person)->get('/profile?tab=review')->assertSee('value="members" required checked', false);
    }

    public function test_republishing_preserves_custom_permissions_unless_owner_disables_public_access(): void
    {
        $person = $this->person('active');
        $person->forceFill(['share_slug' => 'sample-user', 'share_fields' => ['role'], 'share_indexed' => true, 'share_featured' => true])->save();
        $this->actingAs($person)->get('/profile?tab=review')->assertSee('value="public" required checked', false);
        $this->publish($person, 'public')->assertSessionHasNoErrors();
        $this->assertSame(PublicProfile::withSections(['role']), $person->refresh()->share_fields);
        $this->assertTrue($person->share_indexed);
        $this->assertTrue($person->share_featured);
        $this->publish($person, 'members')->assertSessionHasNoErrors();
        $this->assertFalse($person->refresh()->share_indexed);
        $this->assertFalse($person->share_featured);
        $this->assertSame('sample-user', $person->share_slug);
        $this->publish($person, 'public', ['previous_audience' => 'public'])->assertSessionHasErrors('form');
        $this->assertNull($person->refresh()->shareUrl());
        $person->forceFill(['hidden' => true])->save();
        $this->publish($person, 'public', ['visibility' => 'hidden'])->assertSessionHasNoErrors();
        $this->assertTrue($person->refresh()->getAttribute('hidden'));
        $this->assertNull($person->share_fields);
    }
}
