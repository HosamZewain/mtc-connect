<?php

namespace Tests\Feature;

use App\Models\ProfileDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_member_homepages_link_to_the_same_whatsapp_group(): void
    {
        $invite = 'href="https://chat.whatsapp.com/FohJxwFObHPKs7AkRUDIt2" target="_blank" rel="noopener noreferrer"';
        $this->get('/')->assertOk()->assertSee('انضم للمجتمع في جروب الواتساب')->assertSee($invite, false);
        $this->actingAs($this->member())->get('/home')->assertOk()
            ->assertSee('انضم للمجتمع في جروب الواتساب')->assertSee($invite, false);
    }

    private function member(array $fields = []): User
    {
        $user = User::factory()->create($fields + [
            'state' => 'active', 'joined_at' => now(), 'hidden' => false,
            'profile' => ['role' => 'Developer', 'bio' => 'Published profile'],
            'whatsapp' => '+201012345678',
        ])->refresh();
        DB::table('listings')->insert(['user_id' => $user->id, 'side' => 'need', 'kind' => 'شراكة', 'description' => 'Current item']);

        return $user;
    }

    private function sendStep(string $tab, array $values, bool $publish = true)
    {
        $revision = $this->get('/profile?tab='.$tab)->assertOk()->viewData('revision');
        $action = $publish ? ['publish_changes' => '1'] : ['goto' => 'exit'];

        return $this->post($publish ? '/profile/publish' : '/profile', compact('tab', 'revision') + $action + $values);
    }

    public function test_existing_member_can_apply_edits_from_every_step_with_current_and_saved_changes(): void
    {
        Storage::fake('local');
        $owner = $this->member();
        $other = $this->member();
        $url = '/people/'.$owner->id;
        $this->actingAs($owner);
        $this->sendStep('collaboration', ['items' => [['description' => 'Pending service', 'side' => 'offer', 'payment' => 'free']]], false)->assertRedirect('/home');
        foreach (['/home', $url, '/profile?tab=basics', '/profile?tab=review'] as $page) {
            $this->get($page)->assertSee('عندك تعديلات لسه ما اتنشرتش')->assertSee('الأقسام المعدّلة · التعاون');
        }
        $this->get($url.'?preview=1')->assertDontSee('تعديلات غير منشورة');
        $this->actingAs($other)->get($url)->assertDontSee('تعديلات غير منشورة')->assertDontSee('Pending service');
        $steps = [
            'basics' => ['role' => 'Lead Engineer'],
            'experience' => ['years' => 8],
            'collaboration' => ['items' => [['side' => 'offer', 'description' => 'Updated service', 'payment' => 'paid']]],
            'files' => ['cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%Test\n%%EOF"), 'cv_access' => 'members'],
            'links' => ['links' => [['url' => 'https://profile.example.org', 'type' => 'Website', 'access' => 'members']]],
        ];
        foreach ($steps as $tab => $values) {
            $this->actingAs($owner->refresh())->get('/profile?tab='.$tab)
                ->assertSee('حفظ ونشر التعديلات')->assertSee('formaction="/profile/publish"', false)
                ->assertSee('حفظ ومتابعة')->assertSee('حفظ وخروج');
            $this->sendStep($tab, $values)->assertSessionHasNoErrors()->assertRedirect($url);
            $this->assertDatabaseCount('profile_drafts', 0);
            $this->actingAs($owner->refresh())->get($url)->assertDontSee('تعديلات غير منشورة');
            if ($tab === 'basics') {
                $this->actingAs($other)->get($url)->assertSee('Pending service')->assertSee('Lead Engineer');
            }
        }
        $this->actingAs($other)->get($url)->assertSee('٨ سنين خبرة')->assertSee('Updated service')
            ->assertSee('/files/'.$owner->id.'/cv')->assertSee('https://profile.example.org');
    }

    public function test_missing_fields_keep_draft_and_stale_submission_cannot_overwrite_it(): void
    {
        $owner = $this->member();
        $this->actingAs($owner);
        $old = $this->get('/profile?tab=basics')->viewData('revision');
        $this->sendStep('collaboration', ['items' => [['side' => 'offer', 'description' => 'Needs payment']]])
            ->assertRedirect('/profile?tab=review')->assertSessionHasErrors('form');
        $this->get('/profile?tab=review')->assertSee('اختار المقابل')->assertSee('Needs payment');
        $this->post('/profile/publish', ['tab' => 'basics', 'publish_changes' => 1, 'revision' => $old, 'role' => 'Stale'])
            ->assertSessionHasErrors('form');
        $this->assertSame('Developer', $owner->fresh()->p('role'));
        $this->assertDatabaseHas('listings', ['description' => 'Current item']);
        $this->assertSame('Needs payment', ProfileDraft::find($owner->id)->payload['items'][0]['description']);
    }

    public function test_no_change_no_warning_and_quick_publish_preserves_visibility_and_consent(): void
    {
        $owner = $this->member(['hidden' => true]);
        $this->actingAs($owner);
        $this->sendStep('links', ['links' => [['url' => '', 'type' => 'Website', 'access' => 'hidden']]], false);
        $this->get('/home')->assertDontSee('تعديلات غير منشورة');
        $this->sendStep('basics', ['city' => 'Cairo'])->assertSessionHasNoErrors();
        $this->assertTrue($owner->refresh()->getAttribute('hidden'));
        $this->assertSame('Cairo', $owner->p('city'));
        foreach (['draft', 'revise', 'pending'] as $state) {
            $applicant = User::factory()->create(compact('state'));
            $this->actingAs($applicant)->get('/profile?tab=basics')->assertDontSee('name="publish_changes"', false);
            $this->post('/profile/publish', ['tab' => 'basics', 'publish_changes' => '1'])->assertForbidden();
            $this->assertSame($state, $applicant->fresh()->state);
        }
    }

    public function test_sharing_icon_exposes_only_the_public_url_and_owner_controls(): void
    {
        $owner = $this->member();
        $viewer = $this->member();
        $url = '/people/'.$owner->id;
        $this->actingAs($owner)->get($url)->assertSee('aria-label="مشاركة"', false)->assertSee('lucide-share-2')
            ->assertSee('تفعيل رابط البروفايل العام')->assertDontSee('data-share-url');
        $this->assertNull($owner->fresh()->shareUrl());
        $this->actingAs($viewer)->get($url)->assertDontSee('data-profile-share')->assertDontSee('from_profile');
        $input = ['enabled' => 1, 'from_profile' => '1', 'sharing' => 'yes', 'slug' => 'public-only'];
        $this->actingAs($owner)->post('/settings/sharing', $input + ['fields' => ['whatsapp']])->assertSessionHasErrors('fields.0');
        $this->post('/settings/sharing', $input + ['fields' => ['role']])->assertSessionHasNoErrors()->assertRedirect($url.'#profile-share');
        $public = url('/u/public-only');
        foreach ([$owner->refresh(), $viewer] as $user) {
            $this->actingAs($user)->get($url)->assertSee('data-profile-share')->assertSee('نسخ رابط البروفايل العام')
                ->assertSee('data-share-url="'.$public.'"', false)->assertSee('facebook.com/sharer/sharer.php?u='.rawurlencode($public))
                ->assertSee('wa.me/?text='.rawurlencode($public))->assertSee('linkedin.com/sharing/share-offsite/?url='.rawurlencode($public))
                ->assertDontSee(rawurlencode(url($url)))->assertDontSee('name="from_profile"', false);
        }
        $this->actingAs($owner)->post('/settings/sharing', $input + ['fields' => ['name']])->assertSessionHasErrors('form');
        $this->assertSame(\App\Support\PublicProfile::withSections(['role']), $owner->fresh()->share_fields);
        $this->post('/settings/sharing', [])->assertRedirect('/settings#sharing');
        $this->actingAs($viewer)->get($url)->assertDontSee('data-profile-share')->assertDontSee('public-only');
    }
}
