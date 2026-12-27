<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Jobs\DeliverPush;
use App\Models\Company;
use App\Models\User;
use App\Support\AvatarPreview;
use App\Support\DevicePush;
use App\Support\MemberProfile;
use App\Support\Membership;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function user(array $args = []): User
    {
        return User::factory()->create($args + ['state' => 'active', 'profile' => ['role' => 'Designer'], 'birthday' => '1994-04-27', 'whatsapp' => '+201010000000', 'hidden' => false, 'available' => true, 'joined_at' => now()])->refresh();
    }

    private function admin()
    {
        return $this->user(['super' => true, 'hidden' => true]);
    }

    private function payload()
    {
        return ['name' => 'ندى أحمد', 'bio' => 'بعلم التسويق وأساسيات البيع', 'city' => 'المنصورة', 'whatsapp' => '+201010101099', 'cv_access' => 'contacts', 'terms' => [], 'years' => '11',
            'skill' => [DB::table('terms')->where('kind', 'skill')->value('id')], 'field' => [1], 'consent' => 1, 'items' => [['side' => 'offer', 'kind' => 'استشارة', 'description' => 'تسويق المشاريع', 'payment' => 'free'], ['side' => 'need', 'kind' => 'شراكة', 'description' => 'سر خاص', 'private' => 'on']], 'links' => [['url' => 'https://private.example.org', 'access' => 'hidden'], ['url' => 'https://portfolio.example.org', 'access' => 'contacts'], ['url' => 'https://public.example.org', 'access' => 'members']]];
    }

    public function test_suspension_prevents_new_sessions_and_member_text_is_escaped()
    {
        $u = $this->user(['state' => 'suspended', 'name' => '<b>Example</b>', 'password' => 'demo-pass']);
        $this->post('/login', ['email' => $u->email, 'password' => 'demo-pass', 'remember' => 1])->assertSessionHasErrors();
        $this->assertGuest();
        $this->actingAs($this->admin())->get('/admin/members?state=suspended')->assertOk()->assertSee($u->name)->assertDontSee($u->name, false)->assertHeader('Content-Security-Policy');
        $data = $this->payload();
        $data['items'][0]['description'] = '<em>Demo</em>';
        $this->post('/profile', ['role' => 'C++ & R&D', 'name' => '<b>Demo</b>'] + $data)->assertSessionHasErrors(['name', 'items.0.description'])->assertSessionDoesntHaveErrors('role');
    }

    public function test_admin_tables_filter_full_results_and_scope_records_before_pagination()
    {
        $owner = $this->admin();
        $this->actingAs($owner);
        $early = $this->user(['name' => 'أحمد المنصورة']);
        foreach (range(1, 20) as $n) {
            $this->user(['name' => 'Regular '.$n]);
        }
        $reviewer = $this->user(['permissions' => ['suggestions', 'reports', 'closeOpp']]);
        $this->get('/admin/access?q='.urlencode('احمد المنصوره').'&state=regular')->assertOk()->assertSee($early->name)->assertDontSee('Regular 1');
        $this->get('/admin/access?state=moderators')->assertOk()->assertSee($reviewer->name)->assertDontSee($early->name);
        $this->get('/admin/access?sort=oldest')->assertOk()->assertSee('sort=oldest&amp;page=2', false);
        $this->get('/admin/members')->assertSee('data-dialog="admission"', false);
        $this->get('/admin/events')->assertSee('إنشاء مناسبة');
        foreach (array_keys(AdminController::NAV) as $page) {
            $this->get('/admin/'.$page)->assertOk()->assertSee('<table', false);
            if (! in_array($page, ['site', 'gallery', 'dashboard'])) {
                $this->get('/admin/'.$page.'?q=999&sort=oldest')->assertOk();
            }
        }
        DB::table('terms')->insert(['kind' => 'skill', 'label' => 'Pending choice', 'state' => 'pending', 'author' => $early->id]);
        $this->actingAs($reviewer);
        $this->get('/admin/terms?kind=skill')->assertSee('Pending choice')->assertDontSee('Laravel')->assertDontSee('إضافة اختيار');
        $this->get('/admin/terms?state=active')->assertSessionHasErrors('state');
        $this->get('/admin/companies')->assertForbidden();
        $this->get('/admin/audit')->assertForbidden();
        $this->get('/admin/opps?state=review')->assertSessionHasErrors('state');
    }

    public function test_registration_redisplays_only_text_after_validation()
    {
        $this->from('/register')->post('/register', ['name' => ['Example'], 'email' => ['example@example.org'], 'birthday' => ['2000-01-01']])
            ->assertRedirect('/register')->assertSessionHasErrors(['name', 'email', 'birthday']);
        $this->get('/register')->assertOk()->assertSee('اكتب اسمك في خانة واحدة.')->assertDontSee('example@example.org');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_public_and_staff_pages()
    {
        foreach (['/', '/login', '/forgot', '/register', '/reset/example'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (['/people', '/profile', '/admin', '/opportunities', '/home', '/files/1/cv'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        $person = $this->user();
        $this->actingAs($person)->get('/admin')->assertForbidden();
        $this->actingAs($this->admin());
        foreach (['/home', '/people', '/people/'.$person->id, '/profile', '/connections', '/settings', '/alerts', '/opportunities', '/events', '/admin/events/edit', '/opportunities/edit', '/admin/members/'.$person->id, '/admin/preview'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (array_keys(AdminController::NAV) as $key) {
            $this->get('/admin/'.$key)->assertOk();
        }
    }

    public function test_registration_requires_mobile_and_title_even_after_linkedin()
    {
        $this->get('/login')->assertDontSee('name="whatsapp"', false)->assertDontSee('name="role"', false);
        $this->get('/register')->assertSee('name="whatsapp" required', false)->assertSee('name="role" required', false);
        $input = ['name' => 'Example', 'agree' => 1, 'email' => 'new@example.test', 'birthday' => '1992-05-10'];
        $pass = Str::random(20);
        $this->post('/register', $input + ['password' => $pass, 'password_confirmation' => $pass])
            ->assertSessionHasErrors(['role', 'whatsapp']);
        $this->withSession(['linked' => ['id' => 'example-id', 'email' => $input['email'], 'picture' => 'https://media.licdn.com/example', 'verified' => true]]);
        $this->post('/register', $input)->assertSessionHasErrors(['role', 'whatsapp']);
        $this->post('/register', $input + ['role' => '<b>Role</b>', 'whatsapp' => '0101'])->assertSessionHasErrors(['role', 'whatsapp']);
        $this->post('/register', $input + ['role' => '   ', 'whatsapp' => '+442079460018'])->assertSessionHasErrors(['role', 'whatsapp']);
        $this->assertDatabaseCount('users', 0);
        $this->post('/register', $input + ['role' => 'طالب', 'whatsapp' => '٠١٠١٢٣٤٥٦٧٨', 'use_picture' => 1])->assertSessionHasNoErrors()->assertRedirect('/');
        $user = User::firstOrFail();
        $this->assertSame('طالب', $user->p('role'));
        $this->assertSame('https://media.licdn.com/example', $user->p('li_picture'));
        $this->assertSame('+201012345678', $user->whatsapp);
        $this->assertNotSame($user->whatsapp, $user->getRawOriginal('whatsapp'));
        $this->get('/profile?tab=basics')->assertSee('value="طالب"', false)->assertSee('value="+201012345678"', false);
        $this->tab('basics', ['role' => '', 'bio' => 'Demo']);
        $this->tab('collaboration', ['items' => [['side' => 'need', 'description' => 'Demo']]]);
        $this->publish(['consent' => 1])->assertSessionHasErrors('form');
        $this->assertSame('طالب', $user->refresh()->p('role'));
    }

    public function test_legacy_members_complete_only_missing_details_before_confirming_or_waiting()
    {
        $admin = $this->admin();
        DB::table('events')->insert(['title' => 'Demo', 'state' => 'published', 'capacity' => 1, 'author' => $admin->id,
            'place' => 'City', 'description' => 'Test', 'starts' => now()->addDay(), 'ends' => now()->addDays(2)]);
        $url = '/events/1/rsvp';
        $member = $this->user(['state' => 'draft', 'profile' => null, 'whatsapp' => null]);
        $this->actingAs($member)->get('/events/1')->assertSee('name="whatsapp"', false)->assertSee('name="role"', false);
        $this->tab('basics', ['bio' => 'Unpublished draft']);
        $this->post($url, ['action' => 'join'])->assertSessionHasErrors(['role', 'whatsapp']);
        $this->post($url, ['action' => 'wait', 'whatsapp' => '0101', 'role' => 'Analyst'])->assertSessionHasErrors('whatsapp');
        $this->assertDatabaseCount('rsvps', 0);
        $this->post($url, ['action' => 'join', 'role' => 'Analyst', 'whatsapp' => '201012345678'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $member->refresh()->state);
        $this->assertSame('', $member->p('bio'));
        $this->assertSame('Analyst', $member->p('role'));
        $this->assertSame('+201012345678', $member->whatsapp);
        $this->get('/profile?tab=basics')->assertSee('Unpublished draft')->assertSee('Analyst')->assertSee('+201012345678');
        $this->get('/events/1')->assertDontSee('name="whatsapp"', false);
        $other = $this->user(['profile' => ['role' => 'Existing'], 'whatsapp' => null]);
        $this->actingAs($other)->get('/events/1')->assertDontSee('name="role"', false)->assertSee('name="whatsapp"', false);
        $this->post($url, ['action' => 'wait'])->assertSessionHasErrors('whatsapp');
        $this->post($url, ['action' => 'wait', 'role' => 'Ignored', 'whatsapp' => '+12025550102'])->assertSessionHasNoErrors();
        $this->assertSame('Existing', $other->refresh()->p('role'));
        $this->assertDatabaseHas('rsvps', ['user_id' => $other->id, 'state' => 'waiting']);
        $member->forceFill(['profile' => null, 'whatsapp' => null])->save();
        $this->actingAs($member)->get('/events/1')->assertSee('حفظ بياناتي');
        $this->post($url, ['action' => 'complete', 'whatsapp' => '1012345678', 'role' => 'Tester'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('rsvps', ['user_id' => $member->id, 'state' => 'confirmed']);
        $this->assertDatabaseHas('rsvps', ['user_id' => $other->id, 'state' => 'waiting']);
        $this->get('/profile?tab=basics')->assertSee('Analyst');
        $this->actingAs($admin)->get('/admin/events/1/attendance')->assertSee('Tester')->assertSee('+201012345678');
        $other->forceFill(['whatsapp' => null])->save();
        $this->actingAs($other)->post($url, ['action' => 'leave'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('rsvps', ['user_id' => $other->id]);
    }

    public function test_registration_birthday_email_and_review()
    {
        Notification::fake();
        $date = today()->subYearsNoOverflow(18);
        $password = bin2hex(random_bytes(12));
        $input = ['agree' => 1, 'email' => 'member@example.org', 'role' => 'Designer', 'whatsapp' => '01012345678', 'name' => 'سمر', 'password' => $password, 'password_confirmation' => $password];
        $this->post('/register', $input + ['birthday' => $date->copy()->addDay()->toDateString()])->assertSessionHasErrors('birthday');
        $this->post('/register', $input + ['birthday' => $date->toDateString()])->assertRedirect('/');
        $user = User::firstOrFail();
        $this->assertNotSame($date->toDateString(), $user->getRawOriginal('birthday'));
        Notification::assertNothingSent();
        $this->assertNull($user->email_verified_at);
        $this->get('/profile')->assertOk();
        $this->get('/status')->assertRedirect('/profile');
        $this->get('/people')->assertOk();
        $this->tab('basics', ['name' => 'سمر', 'bio' => 'مهتمة بالتسويق']);
        $this->publish(['consent' => 1])->assertSessionHasErrors('form');
        $this->tab('basics', ['whatsapp' => '+201010000000']);
        $this->publish(['consent' => 1])->assertSessionHasErrors('form');
        $this->tab('collaboration', ['items' => [['side' => 'need', 'description' => 'سر خاص', 'private' => 'on']]]);
        $this->publish()->assertSessionHasErrors('consent');
        $this->publish(['consent' => 1])->assertSessionHasNoErrors()->assertRedirect('/status');
        $this->assertSame('pending', $user->refresh()->state);
        $this->assertDatabaseCount('profile_drafts', 0);
        $this->actingAs($user)->get('/status')->assertOk();
        $this->get('/events')->assertOk();
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/members/'.$user->id)->assertOk()->assertDontSee('سر خاص')->assertDontSee($date->toDateString());
        $this->post('/admin/members/'.$user->id, ['action' => 'active'])->assertRedirect('/admin/members');
        $this->actingAs($user->refresh())->get('/home')->assertOk();
    }

    public function test_automatic_membership_requires_first_complete_publish_with_consent()
    {
        $admin = $this->admin();
        $pending = $this->user(['state' => 'pending']);
        $moderator = $this->user(['permissions' => ['accept']]);
        $this->actingAs($moderator)->get('/admin/members')->assertDontSee('name="mode"', false);
        $this->post('/admin/members/mode', ['mode' => 'automatic'])->assertForbidden();
        $this->assertFalse(Membership::automatic());
        $this->actingAs($admin)->from('/admin/members')->post('/admin/members/mode', ['mode' => 'automatic'])->assertRedirect('/admin/members');
        $this->assertTrue(Membership::automatic());
        $this->assertSame('pending', $pending->refresh()->state);
        $this->assertDatabaseHas('audit', ['actor' => $admin->id, 'subject' => 'automatic_membership']);
        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee('القبول تلقائي')->assertDontSee('الإدارة بتراجع كل طلب');
        $this->get('/register')->assertOk()->assertSee('هتتفعل تلقائيًا')->assertDontSee('بعد مراجعة الإدارة');
        $this->post('/register', ['birthday' => '1990-02-01', 'role' => 'Designer', 'whatsapp' => '01012345678', 'agree' => 1, 'email' => 'automember@example.org', 'name' => 'أحمد', 'password' => 'sample77', 'password_confirmation' => 'sample77'])->assertRedirect('/');
        $person = User::whereEmail('automember@example.org')->firstOrFail();
        $this->assertSame('draft', $person->state);
        $this->get('/people')->assertOk();
        $accepted = ['consent' => 1, 'membership_mode' => 'automatic'];
        $this->publish($accepted)->assertSessionHasErrors('form');
        $this->post('/profile', $this->payload())->assertSessionHasNoErrors();
        $this->get('/profile?tab=review')->assertSee('تفعيل العضوية ونشر البروفايل')->assertSee('value="automatic"', false);
        $this->publish(['membership_mode' => 'automatic'])->assertSessionHasErrors('consent');
        $this->publish(['consent' => 1, 'membership_mode' => 'manual'])->assertSessionHasErrors('form');
        $this->assertSame('draft', $person->refresh()->state);
        $this->publish($accepted)->assertSessionHasNoErrors()->assertRedirect('/people/'.$person->id);
        $this->assertSame('active', $person->refresh()->state);
        $this->assertNotNull($person->joined_at);
        $this->assertDatabaseHas('alerts', ['user_id' => $person->id, 'title' => 'حالة عضويتك · مقبول']);
        $this->assertDatabaseHas('audit', ['subject' => $person->id, 'action' => 'قبول عضوية تلقائي']);
        $this->actingAs($person)->get('/people')->assertOk();
        $revise = $this->user(['state' => 'revise']);
        $this->actingAs($revise)->post('/profile', $this->payload())->assertSessionHasNoErrors();
        $this->publish($accepted)->assertRedirect('/status');
        $this->assertSame('pending', $revise->refresh()->state);
        $this->actingAs($admin)->post('/admin/members/mode', ['mode' => 'manual'])->assertSessionHasNoErrors();
        $this->assertFalse(Membership::automatic());
        $this->assertSame('active', $person->refresh()->state);
    }

    public function test_member_table_filters_sort_and_permissions()
    {
        $draft = $this->user(['state' => 'draft', 'name' => 'Draft Only']);
        $a = $this->user(['state' => 'pending', 'name' => 'أحمد سمير', 'profile' => ['city' => 'المنصورة', 'role' => 'Developer'], 'last_visit_at' => now()]);
        $b = $this->user(['state' => 'pending', 'name' => 'Older Visit', 'last_visit_at' => now()->subDays(2)]);
        $this->actingAs($this->admin())->get('/admin/members?state=pending&sort=visit')->assertOk()
            ->assertSee('<table', false)->assertSeeInOrder([$a->name, $b->name])->assertDontSee($draft->name)
            ->assertSee('name="members['.$a->id.']"', false)->assertSee(Membership::revision($a));
        foreach (['احمد', 'المنصوره', 'developer', '#'.$a->id] as $q) {
            $this->get('/admin/members?q='.urlencode($q))->assertOk()->assertSee($a->name)->assertDontSee($b->name);
        }
        $this->get('/admin/members?state=draft')->assertSee($draft->name)->assertDontSee('name="members['.$draft->id.']"', false);
        $admin = auth()->user();
        $saved = $this->user(['state' => 'draft', 'name' => 'Started Profile']);
        $this->actingAs($saved)->post('/profile', $this->payload())->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/admin/members?state=saved')->assertOk()->assertSee($saved->name)->assertDontSee($draft->name)->assertDontSee('سر خاص');
        $this->get('/admin/members?state=registered')->assertOk()->assertSee($draft->name)->assertDontSee($saved->name);
        $this->actingAs($this->user(['permissions' => ['review']]))->get('/admin/members')
            ->assertSee($a->name)->assertDontSee($draft->name)->assertDontSee('إجراء جماعي')->assertDontSee('حفظ مسودة');
    }

    public function test_bulk_approval_is_atomic_and_rechecks_all_profiles()
    {
        $a = $this->user(['state' => 'pending', 'joined_at' => null]);
        $b = $this->user(['state' => 'pending', 'joined_at' => null]);
        $batch = ['members' => [$a->id => Membership::revision($a), $b->id => Membership::revision($b)], 'action' => 'active'];
        $this->actingAs($this->user(['permissions' => ['review']]))->post('/admin/members/bulk', $batch)->assertForbidden();
        $staff = $this->user(['permissions' => ['accept']]);
        $b->forceFill(['profile' => ['bio' => 'Changed after selection']])->save();
        $this->actingAs($staff)->post('/admin/members/bulk', $batch)->assertSessionHasErrors('form');
        $this->assertSame('pending', $a->refresh()->state);
        $this->assertDatabaseCount('alerts', 0);
        $batch['members'][$b->id] = Membership::revision($b->refresh());
        $this->from('/admin/members?state=pending')->post('/admin/members/bulk', $batch)->assertSessionHasNoErrors()->assertRedirect('/admin/members?state=pending');
        foreach ([$a, $b] as $person) {
            $this->assertSame('active', $person->refresh()->state);
            $this->assertNotNull($person->joined_at);
            $this->assertDatabaseHas('audit', ['actor' => $staff->id, 'action' => 'قرار عضوية active', 'subject' => $person->id]);
            $this->assertDatabaseHas('alerts', ['user_id' => $person->id]);
        }
        $this->post('/admin/members/bulk', $batch)->assertSessionHasErrors('form');
        $this->assertDatabaseCount('alerts', 2);
    }

    public function test_bulk_decisions_enforce_reasons_state_and_protected_accounts()
    {
        $staff = $this->user(['permissions' => ['reject', 'suspend']]);
        $admin = $this->admin();
        $peer = $this->user(['permissions' => ['accept']]);
        $this->actingAs($staff);
        foreach (['revise', 'rejected'] as $action) {
            $person = $this->user(['state' => 'pending']);
            $data = ['members' => [$person->id => Membership::revision($person)], 'action' => $action];
            $this->post('/admin/members/bulk', $data)->assertSessionHasErrors('form');
            $this->post('/admin/members/bulk', $data + ['note' => 'سبب القرار'])->assertSessionHasNoErrors();
            $this->assertSame($action, $person->refresh()->state);
            $this->assertSame('سبب القرار', $person->review_note);
        }
        $member = $this->user();
        $suspend = ['members' => [$member->id => Membership::revision($member)], 'action' => 'suspended', 'note' => 'سبب الإيقاف'];
        $this->post('/admin/members/bulk', $suspend)->assertSessionHasErrors('confirm');
        $suspend['confirm'] = 1;
        foreach ([$staff, $admin, $peer] as $blocked) {
            $mixed = $suspend;
            $mixed['members'][$blocked->id] = Membership::revision($blocked);
            $this->post('/admin/members/bulk', $mixed)->assertForbidden();
            $this->assertSame('active', $member->refresh()->state);
        }
        $this->post('/admin/members/bulk', $suspend)->assertSessionHasNoErrors();
        $this->assertSame('suspended', $member->refresh()->state);
        $this->post('/admin/members/bulk', ['members' => [$member->id => Membership::revision($member)], 'action' => 'restore'])->assertSessionHasNoErrors();
        $this->assertSame('active', $member->refresh()->state);
    }

    public function test_browsing_before_publication_is_read_only_except_rsvp()
    {
        $owner = $this->user(['name' => 'Profile Owner', 'profile' => ['role' => 'Engineer', 'contact' => 'personal@example.org', 'links' => [['access' => 'members', 'label' => 'Website', 'url' => 'https://protected.example.org']]]]);
        $hidden = $this->user(['hidden' => true, 'name' => 'Hidden Member']);
        $opportunity = ['kind' => 'توظيف', 'payment' => 'paid', 'title' => 'Open Position', 'description' => 'Published opportunity'];
        $company = ['name' => 'Community Company', 'specialties' => ['Development'], 'links' => []];
        DB::table('opportunities')->insert(['user_id' => $owner->id, 'state' => 'published', 'published' => json_encode($opportunity), 'pending' => json_encode(['title' => 'Confidential revision'])]);
        DB::table('companies')->insert(['user_id' => $owner->id, 'state' => 'pending', 'published' => json_encode($company), 'pending' => json_encode(['name' => 'Confidential revision'])]);
        $event = ['author' => $owner->id, 'title' => 'Community Day', 'description' => 'First gathering', 'place' => 'Mansoura', 'starts' => now()->addDays(3), 'ends' => now()->addDays(4)];
        DB::table('events')->insert($event + ['state' => 'published']);
        DB::table('events')->insert($event + ['state' => 'draft']);
        $this->actingAs($owner)->post('/events/1/rsvp', ['action' => 'join'])->assertSessionHasNoErrors();
        foreach (['draft', 'revise', 'pending'] as $state) {
            $viewer = $this->user(['state' => $state, 'name' => 'New '.$state]);
            $this->actingAs($viewer);
            $message = $state === 'pending' ? 'بروفايلك قيد المراجعة' : 'انشر بروفايلك عشان تفتح بروفايلات الأعضاء';
            foreach (['/', '/home', '/people'] as $path) {
                $this->get($path)->assertOk()->assertSee($message)->assertSee($owner->name)->assertDontSee($hidden->name)
                    ->assertDontSee('href="/people/'.$owner->id.'"', false)->assertDontSee('personal@example.org')->assertDontSee('protected.example.org')
                    ->assertDontSee('href="/connections"', false)->assertDontSee('أضف فرصة');
            }
            $this->get('/people/'.$owner->id)->assertRedirect('/people');
            $this->get('/people/'.$owner->id.'/work/1')->assertRedirect('/people');
            $this->get('/files/'.$owner->id.'/cv')->assertNotFound();
            $this->get('/u/public-member')->assertRedirect('/people');
            $this->get('/companies')->assertOk()->assertSee('Community Company')->assertDontSee('أضف شركة');
            $this->get('/companies/1')->assertOk()->assertSee('Community Company')->assertDontSee('Confidential revision');
            $this->get('/opportunities')->assertOk()->assertSee('Open Position')->assertDontSee('أضف فرصة');
            $this->get('/opportunities/1')->assertOk()->assertSee('Published opportunity')->assertDontSee('Confidential revision')
                ->assertDontSee('href="/people/'.$owner->id.'"', false)->assertDontSee('إرسال الاهتمام')->assertDontSee('/report');
            foreach (['/companies/edit', '/opportunities/edit', '/connect/'.$owner->id, '/opportunities/1/interest', '/suggest', '/report', '/block/'.$owner->id] as $path) {
                $this->post($path)->assertRedirect('/status');
            }
            $this->get('/events/2')->assertNotFound();
            $this->get('/events/1')->assertOk()->assertSee('هحضر')->assertSee($owner->name)->assertDontSee('href="/people/'.$owner->id.'"', false);
            $this->post('/events/1/rsvp', ['action' => 'leave', 'remove' => $owner->id])->assertForbidden();
            foreach (['maybe' => 'maybe', 'declined' => 'declined', 'join' => 'confirmed'] as $action => $expected) {
                $this->post('/events/1/rsvp', compact('action'))->assertSessionHasNoErrors()->assertRedirect();
                $this->assertDatabaseHas('rsvps', ['user_id' => $viewer->id, 'state' => $expected]);
            }
            $this->get('/events')->assertSee('هتحضر');
            $this->actingAs($owner)->get('/events/1')->assertSee($viewer->name);
            $this->actingAs($viewer)->post('/events/1/rsvp', ['action' => 'leave'])->assertSessionHasNoErrors();
            $this->assertDatabaseMissing('rsvps', ['user_id' => $viewer->id]);
        }
        foreach (['suspended', 'rejected'] as $state) {
            $this->actingAs($this->user(['state' => $state]))->get('/events')->assertRedirect('/status');
            $this->post('/events/1/rsvp', ['action' => 'join'])->assertRedirect('/status');
        }
        $this->assertDatabaseCount('rsvps', 1);
        $this->assertSame(0, $owner->refresh()->profile_views);
    }

    public function test_dashboard_totals_match_homepage_and_admin_filters_without_exposing_drafts()
    {
        $this->freezeTime();
        $admin = $this->admin();
        $owner = $this->user(['created_at' => now()->subDays(8), 'profile_views' => 9]);
        $draft = $this->user(['state' => 'draft']);
        $this->actingAs($draft)->post('/profile', $this->payload())->assertSessionHasNoErrors();
        $this->user(['state' => 'draft']);
        $this->user(['state' => 'pending']);
        $this->user(['state' => 'suspended']);
        $this->user(['state' => 'rejected']);
        $staff = $this->user(['permissions' => ['dashboard'], 'hidden' => true]);
        $reviewer = $this->user(['permissions' => ['review']]);
        foreach (['published', 'pending', 'closed'] as $state) {
            DB::table('opportunities')->insert(['user_id' => $owner->id, 'state' => $state, 'published' => $state === 'published' ? '{}' : null]);
        }
        foreach (['published', 'pending', 'archived'] as $state) {
            DB::table('companies')->insert(['user_id' => $owner->id, 'state' => $state, 'published' => '{}']);
        }
        foreach (['published', 'cancelled', 'draft'] as $state) {
            DB::table('events')->insert(['author' => $owner->id, 'title' => 'Event', 'description' => 'Description', 'place' => 'Mansoura', 'starts' => now()->addDay(), 'ends' => now()->addDays(2), 'state' => $state]);
        }
        DB::table('rsvps')->insert(['event_id' => 1, 'user_id' => $draft->id, 'state' => 'confirmed']);
        $this->actingAs($reviewer)->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin')->assertRedirect('/admin/members');
        $this->actingAs($staff)->get('/admin/dashboard')->assertOk()->assertDontSee('/admin/members')->assertDontSee('سر خاص');
        $this->get('/admin/members')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/dashboard');
        $page = $this->get('/admin/dashboard')->assertOk()->assertSee('التسجيلات الجديدة')->assertSee('البروفايلات المنشورة')->assertDontSee('سر خاص');
        $stats = $page->viewData('stats');
        $this->assertSame(['registered' => 9, 'published' => 2, 'companies' => 2, 'opportunities' => 1, 'events' => 1], $stats['totals']);
        $this->assertSame(9, array_sum($stats['breakdown']));
        $this->assertSame(1, $stats['breakdown']['saved']);
        $this->assertSame(1, $stats['breakdown']['registered']);
        $this->assertSame(2, $stats['breakdown']['hidden']);
        $this->assertSame(1, $stats['responses']['confirmed']);
        $this->assertSame(9, $stats['views']);
        $this->assertCount(7, $stats['series']);
        $this->assertSame(8, array_sum($stats['series']));
        $this->assertSame(9, array_sum($this->get('/admin/dashboard?days=30')->viewData('stats')['series']));
        $this->get('/admin/members?state=visible')->assertSee($owner->name)->assertDontSee($staff->name);
        $this->get('/admin/members?state=hidden')->assertSee($staff->name)->assertDontSee($owner->name);
        $this->get('/admin/preview')->assertViewHas('stats', $stats['totals']);
        auth()->logout();
        $this->get('/')->assertOk()->assertViewHas('stats', $stats['totals'])
            ->assertSeeInOrder(['الأعضاء المسجلين', 'أعضاء المجتمع', 'الشركات', 'الفرص', 'المناسبات'])
            ->assertDontSee('سر خاص')->assertDontSee('حفظ مسودة');
    }

    public function test_privacy_and_connections()
    {
        $a = $this->user();
        $b = $this->user();
        $admin = $this->admin();
        $this->actingAs($a)->post('/profile', $this->payload() + ['cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('listings', 0);
        $this->get('/profile')->assertSee('اللي هيظهر للأعضاء')->assertSee('تسويق المشاريع');
        $this->publish()->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertTrue((bool) DB::table('listings')->where('side', 'need')->value('private'));
        $this->actingAs($b)->get("/people/$a->id")->assertOk()->assertSee('public.example.org')->assertDontSee('private.example.org')->assertDontSee('portfolio.example.org')->assertDontSee('سر خاص')->assertDontSee($a->email)->assertDontSee($a->whatsapp)->assertDontSee($a->birthday);
        $this->get('/people?q='.urlencode('سر خاص'))->assertOk()->assertDontSee($a->name);
        $this->get('/people?side=need')->assertDontSee($a->name);
        $this->get('/people?min=8&payment=free')->assertSee($a->name);
        $this->get("/files/$a->id/cv")->assertNotFound();
        $msg = ['message' => 'ممكن نتناقش في المشروع الجديد', 'reason' => 'شراكة'];
        $this->post("/connect/$a->id", $msg)->assertRedirect('/connections');
        $this->post("/connect/$a->id", $msg)->assertSessionHasErrors();
        $this->get('/connections')->assertOk();
        $this->post('/connections/1', ['action' => 'accepted'])->assertForbidden();
        $this->actingAs($a)->get('/connections')->assertSee($msg['message'])->assertDontSee($b->email);
        $this->post('/connections/1', ['action' => 'accepted'])->assertRedirect();
        $this->get("/people/$b->id")->assertSee($b->email);
        $this->actingAs($b)->get("/people/$a->id")->assertSee($a->whatsapp)->assertSee($a->email)->assertSee('portfolio.example.org')->assertDontSee('private.example.org')->assertDontSee('سر خاص')->assertDontSee($a->birthday);
        $this->get("/files/$a->id/cv")->assertOk();
        $this->post("/block/$a->id")->assertRedirect('/settings');
        $this->get("/files/$a->id/cv")->assertNotFound();
        $this->actingAs($a)->get("/people/$b->id")->assertNotFound();
    }

    public function test_opportunity_versions_and_interest()
    {
        $a = $this->user();
        $b = $this->user();
        $admin = $this->admin();
        $v = ['title' => 'نسخة أولى', 'description' => 'مهتم بشراكة في مشروع تسويق', 'kind' => 'شراكة', 'payment' => 'equity'];
        $this->actingAs($a)->post('/opportunities/edit', $v)->assertRedirect('/opportunities?mine=1');
        $search = '&'.http_build_query(['kind' => $v['kind'], 'q' => 'أولى']);
        $this->get('/opportunities?mine=1'.$search)->assertSee($v['title'])->assertSee('لم تُنشر بعد')->assertSee($a->name);
        $this->actingAs($b)->get('/opportunities?mine=1'.$search)->assertDontSee($v['title']);
        $this->actingAs($b)->get('/opportunities/1')->assertNotFound();
        $this->actingAs($admin)->get('/admin/opps')->assertSee($v['title']);
        $version = hash('sha256', DB::table('opportunities')->value('pending'));
        $this->post('/opportunities/1/decide', ['action' => 'publish', 'version' => $version])->assertRedirect();
        $this->actingAs($a)->post('/opportunities/edit/1', ['title' => 'نسخة تانية'] + $v)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/opportunities/1/decide', ['action' => 'publish', 'version' => $version])->assertSessionHasErrors();
        $this->actingAs($b)->get('/opportunities/1')->assertSee($v['title'])->assertDontSee('نسخة تانية');
        $this->post('/opportunities/1/interest', ['message' => 'مهتم بالتعاون'])->assertRedirect();
        foreach (['/home', '/opportunities', '/opportunities/1', '/opportunities?interested=1'] as $url) {
            $this->get($url)->assertSee($v['title'])->assertSee($a->name)->assertSee('/people/'.$a->id)->assertSee('نُشرت '.memberDate(now()));
        }
        $this->get('/opportunities?interested=1')->assertSee($v['title'])->assertSee('أرسلت اهتمامك')->assertDontSee('نسخة تانية')->assertDontSee('مهتم بالتعاون');
        $this->actingAs($a)->get('/opportunities?interested=1')->assertDontSee($v['title']);
        $this->actingAs($a)->get('/opportunities/1')->assertSee('مهتم بالتعاون')->assertDontSee($b->email);
        $this->post('/opportunities/1/decide', ['action' => 'close'])->assertRedirect();
        $this->actingAs($b)->get('/opportunities/1')->assertNotFound();
        $this->get('/opportunities?interested=1')->assertDontSee($v['title'])->assertSee('واتقفلت');
    }

    public function test_event_contact_list_is_private_and_exports_all_confirmed_as_text()
    {
        $admin = $this->admin();
        $member = $this->user(['name' => 'أحمد عادل', 'profile' => ['role' => '=Example & Co', 'contact' => 'work@example.test']]);
        $staff = $this->user(['permissions' => ['rsvp', 'editEvent']]);
        $draft = $this->user(['name' => 'No phone', 'state' => 'draft', 'profile' => null, 'whatsapp' => null]);
        $base = ['state' => 'published', 'author' => $admin->id, 'place' => 'Mansoura', 'description' => 'Demo', 'starts' => now()->addDay(), 'ends' => now()->addDays(2)];
        $id = DB::table('events')->insertGetId(['title' => 'Community Event'] + $base);
        $other = DB::table('events')->insertGetId(['title' => 'Different Event'] + $base);
        foreach ([$member, $draft] as $person) {
            DB::table('rsvps')->insert(['event_id' => $id, 'user_id' => $person->id, 'state' => 'confirmed']);
        }
        foreach (['waiting', 'declined', 'maybe', 'confirmed'] as $state) {
            DB::table('rsvps')->insert(['event_id' => $state === 'confirmed' ? $other : $id, 'user_id' => $this->user()->id, 'state' => $state]);
        }
        foreach (range(1, 24) as $n) {
            DB::table('rsvps')->insert(['event_id' => $id, 'user_id' => $this->user(['name' => 'Person '.$n])->id, 'state' => 'confirmed']);
        }
        $url = "/admin/events/$id/attendance";
        $this->get($url)->assertRedirect('/login');
        foreach ([$member, $staff] as $viewer) {
            $this->actingAs($viewer)->get($url)->assertForbidden();
            $this->post($url.'/download')->assertForbidden();
            $this->get('/events/'.$id)->assertDontSee($url)->assertDontSee('work@example.test');
        }
        $this->assertDatabaseMissing('audit', ['action' => 'تنزيل قائمة الحضور']);
        $this->actingAs($admin)->get('/admin/events')->assertOk()->assertSee($url);
        $this->get('/events/'.$id)->assertSee($url);
        $this->get($url)->assertOk()->assertSee('work@example.test')->assertSee($draft->email)->assertSee('+201010000000')->assertDontSee($member->email)->assertDontSee('Person 24')->assertHeader('Cache-Control', 'no-store, private');
        $this->get($url.'?page=2')->assertOk()->assertSee('Person 24');
        $this->get($url.'?phone=no')->assertSee($draft->email)->assertDontSee('work@example.test');
        $this->get($url.'?phone=yes&q='.urlencode('احمد'))->assertSee($member->name)->assertDontSee($draft->email);
        $result = $this->post($url.'/download?page=2&phone=no')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertDownload();
        $this->assertDatabaseHas('audit', ['action' => 'تنزيل قائمة الحضور', 'actor' => $admin->id, 'subject' => (string) $id]);
        $path = tempnam(sys_get_temp_dir(), 'test-attendance-');
        try {
            file_put_contents($path, $result->getContent());
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
            $zip->close();
            $this->assertCount(27, $xml->sheetData->row);
            $this->assertSame('A1:D27', (string) $xml->autoFilter['ref']);
            $this->assertSame('Person 24', (string) $xml->sheetData->row[26]->c[0]->is->t);
            $this->assertCount(2, $xml->sheetData->row[2]->c);
            foreach ([$member->name, 'work@example.test', '=Example & Co', '+201010000000'] as $index => $text) {
                $cell = $xml->sheetData->row[1]->c[$index];
                $this->assertSame('inlineStr', (string) $cell['t']);
                $this->assertSame($text, (string) $cell->is->t);
            }
        } finally {
            unlink($path);
        }
        DB::table('events')->whereId($id)->update(['state' => 'cancelled']);
        $this->get($url)->assertNotFound();
        $this->post($url.'/download')->assertNotFound();
    }

    public function test_event_pages_are_public_but_the_roster_and_actions_require_an_account()
    {
        $person = $this->user(['name' => 'Private Attendee']);
        $event = ['place' => 'Visible Venue', 'author' => $person->id, 'description' => 'A public description', 'capacity' => 150,
            'starts' => now()->addDay(), 'ends' => now()->addDays(2), 'cover' => 'events/test.png', 'public_preview' => false];
        Storage::disk('local')->put('events/test.png', file_get_contents(public_path('assets/icon-192.png')));
        foreach (['published', 'draft', 'cancelled'] as $state) {
            DB::table('events')->insert($event + ['title' => 'Event '.$state, 'state' => $state]);
        }
        DB::table('rsvps')->insert(['event_id' => 1, 'user_id' => $person->id, 'state' => 'confirmed']);
        $this->get('/')->assertSee('href="/events"', false)->assertDontSee('Event published');
        $this->get('/events')->assertOk()->assertSee('Event published')->assertSee('Visible Venue')->assertDontSee($person->name)
            ->assertDontSee('Event draft')->assertDontSee('Event cancelled');
        $this->get('/sitemap.xml')->assertSee('/events/1')->assertDontSee('/events/2')->assertDontSee('/events/3');
        foreach ([2, 3, 99] as $id) {
            $this->get('/events/'.$id)->assertNotFound();
            $this->get('/events/'.$id.'/cover')->assertNotFound();
        }
        if (extension_loaded('gd')) {
            $this->get('/events/1/cover')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }
        foreach (['', '?attendee=Private&attending=1', '?reply=maybe', '?reply=declined&queue=1'] as $query) {
            $guest = $this->get('/events/1'.$query)->assertOk()->assertSee('Visible Venue')->assertSee('A public description')
                ->assertSeeText('الحد الأقصى للحضور · 150')
                ->assertSee('data-share-url="'.url('/events/1').'"', false)->assertSee('data-share-title="Event published"', false)
                ->assertSeeText('Share')->assertSeeText('Copy Link')->assertDontSeeText('Share Profile')
                ->assertSee('https://wa.me/?text='.rawurlencode(url('/events/1')).'"', false)
                ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode(url('/events/1')).'"', false)
                ->assertSeeTextInOrder(['1 أكّدوا الحضور', '0 يمكن يحضروا', '0 قائمة الانتظار'])
                ->assertSee('/login?event=1')->assertSee('/register?event=1')
                ->assertDontSee($person->name)->assertDontSee($person->email)->assertDontSee('event-person')
                ->assertDontSee('reply-tabs')->assertDontSee('/rsvp')->assertDontSee('name="attendee"', false)
                ->assertViewMissing('attendees')->assertViewMissing('waiting')->assertViewMissing('profiles');
            $this->assertTrue($guest->headers->hasCacheControlDirective('no-store'));
        }
        foreach (['join', 'maybe', 'declined', 'wait', 'leave'] as $action) {
            $this->post('/events/1/rsvp', compact('action'))->assertRedirect('/login');
        }
        $this->get('/admin/events/1/attendance')->assertRedirect('/login');
        $this->post('/admin/events/1/attendance/download')->assertRedirect('/login');
        $this->assertDatabaseCount('rsvps', 1);
        $this->get('/register?event=1')->assertOk();
        $password = Str::random(20);
        $this->post('/register', ['email' => 'guest@example.test', 'role' => 'Designer', 'whatsapp' => '01012345678', 'name' => 'New Registrant', 'agree' => 1,
            'birthday' => '1991-01-20', 'password' => $password, 'password_confirmation' => $password])->assertRedirect('/events/1');
        $this->assertDatabaseCount('rsvps', 1);
        $this->get('/events/1')->assertSee($person->name)->assertDontSee('href="/people/'.$person->id.'"', false);
        $this->get('/events/1?attendee=Private&attending=1')->assertSee('data-share-url="'.url('/events/1').'"', false);
        $this->post('/events/1/rsvp', ['action' => 'join'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('rsvps', 2);
        $this->post('/logout');
        $this->get('/login?event=1')->assertOk();
        $this->post('/login', ['email' => 'guest@example.test', 'password' => $password])->assertRedirect('/events/1');
    }

    public function test_event_cards_count_only_confirmations_and_roster_is_bounded()
    {
        $admin = $this->admin();
        DB::table('events')->insert(['title' => 'Community Event', 'state' => 'published', 'author' => $admin->id, 'public_preview' => 1, 'place' => 'Mansoura', 'description' => 'Demo', 'starts' => now()->addDay(), 'ends' => now()->addDays(2)]);
        foreach ([...array_fill(0, 10, 'confirmed'), 'maybe', 'declined', 'waiting'] as $i => $reply) {
            $person = $this->user(['name' => 'Attendee No '.$i]);
            DB::table('rsvps')->insert(['event_id' => 1, 'user_id' => $person->id, 'state' => $reply]);
        }
        foreach (['/', '/events'] as $path) {
            $this->get($path)->assertSee('أكّدوا الحضور · 10')->assertDontSee('أكّدوا الحضور · 10 من');
        }
        DB::table('events')->where('id', 1)->update(['capacity' => 100]);
        $this->get('/events/1?queue=1')->assertSeeTextInOrder(['10 أكّدوا الحضور', '1 يمكن يحضروا', '1 قائمة الانتظار'])
            ->assertDontSee('Attendee No')->assertViewMissing('waiting')
            ->assertViewHas('counts', fn ($counts) => ! $counts->has('declined'));
        foreach (['/', '/events'] as $path) {
            $this->get($path)->assertSee('أكّدوا الحضور · 10 من 100')->assertDontSee('Attendee No');
        }
        $this->actingAs($admin)->get('/home')->assertSee('أكّدوا الحضور · 10 من 100');
        $this->get('/events')->assertSee('أكّدوا الحضور · 10 من 100');
        $first = $this->get('/events/1')->assertSee('event-roster')->assertSee('Attendee No 9')->assertDontSee('Attendee No 0');
        $this->assertCount(8, $first->viewData('attendees'));
        $visible = User::whereName('Attendee No 9')->firstOrFail();
        $visible->forceFill(['profile' => ['picture' => 'people/9/photo.jpg', 'years' => 8]])->save();
        $this->get('/events/1')->assertSee('/files/'.$visible->id.'/picture?v=')->assertSee('href="/people/'.$visible->id.'"', false);
        $this->get('/people?q=Attendee+No+9')->assertSee('٨ سنين خبرة');
        $visible->forceFill(['hidden' => true])->save();
        $this->get('/events/1')->assertDontSee('/files/'.$visible->id.'/picture')->assertDontSee('href="/people/'.$visible->id.'"', false);
        $this->get('/events/1?attending=2')->assertSee('Attendee No 0');
        $this->get('/events/1?attendee=No+0')->assertSee('Attendee No 0')->assertDontSee('Attendee No 9');
        $this->actingAs($this->user(['state' => 'draft']))->get('/events/1?attendee=No+0')->assertSee('Attendee No 0')->assertDontSee('Attendee No 9');
    }

    public function test_response_tabs_show_shared_replies_and_protect_previous_private_answers()
    {
        $owner = $this->admin();
        $member = $this->user();
        $person = $this->user(['name' => 'Demo Responder']);
        $private = $this->user(['name' => 'Earlier Reply']);
        $draft = $this->user(['state' => 'draft']);
        DB::table('events')->insert(['title' => 'Meetup', 'state' => 'published', 'author' => $owner->id,
            'place' => 'Mansoura', 'description' => 'Demo', 'starts' => now()->addDay(), 'ends' => now()->addDays(2)]);
        DB::table('rsvps')->insert(['event_id' => 1, 'user_id' => $private->id, 'state' => 'maybe']);

        $this->actingAs($person)->get('/events/1')->assertSee('name="share_reply"', false);
        $this->post('/events/1/rsvp', ['action' => 'maybe', 'share_reply' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($member)->get('/events/1')->assertSeeInOrder(['أكّدوا الحضور', 'يمكن يحضروا', 'مش هيحضروا'])
            ->assertViewHas('reply', 'confirmed')->assertDontSee($person->name);
        $this->get('/events/1?reply=maybe')->assertViewHas('counts', fn ($counts) => $counts['maybe'] === 2)
            ->assertSee($person->name)->assertDontSee($private->name)->assertDontSee('name="remove"', false);
        $this->get('/events/1?reply=maybe&attendee=Earlier')->assertSee('مفيش أسماء مطابقة.')->assertDontSee($private->name);
        $this->get('/events/1?reply=declined')->assertDontSee($person->name)->assertSee('مفيش اعتذارات');
        $this->getJson('/events/1?reply=waiting')->assertUnprocessable();
        $this->actingAs($draft)->get('/events/1?reply=maybe')->assertSee('reply-maybe')->assertDontSee($person->name)
            ->assertViewHas('counts', fn ($counts) => $counts['maybe'] === 2);
        $this->actingAs($owner)->get('/events/1?reply=maybe')->assertSee('name="remove"', false)->assertDontSee($private->name);

        $this->actingAs($private)->get('/events/1')->assertSee('ردّك السابق لسه خاص');
        $this->post('/events/1/rsvp', ['action' => 'maybe', 'share_reply' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($person)->post('/events/1/rsvp', ['action' => 'declined', 'share_reply' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($member)->get('/events/1?reply=maybe')->assertSee($private->name)->assertDontSee($person->name);
        $this->get('/events/1?reply=declined')->assertSee($person->name)->assertViewHas('confirmedCount', 0);
        $this->actingAs($person)->post('/events/1/rsvp', ['action' => 'declined'])->assertSessionHasNoErrors();
        $this->actingAs($member)->get('/events/1?reply=declined')->assertDontSee($person->name);
    }

    public function test_meetup_rsvp_and_optional_capacity()
    {
        $a = $this->user();
        $b = $this->user();
        $c = $this->user();
        $admin = $this->admin();
        $v = ['title' => 'لقاء خاص بالمنصورة', 'description' => 'جلسات تعريفية', 'place' => 'المنصورة', 'starts' => now()->addDay()->toDateTimeString(), 'ends' => now()->addDays(2)->toDateTimeString()];
        $this->actingAs($admin)->post('/admin/events/edit', $v)->assertRedirect('/events/1');
        $this->get('/events/1')->assertSee('نشر للجميع');
        $this->get('/admin/events/edit/1')->assertOk();
        $this->actingAs($a)->get('/events/1')->assertNotFound();
        $this->actingAs($admin)->post('/admin/events/1/decide', ['action' => 'publish'])->assertRedirect('/admin/events');
        $this->actingAs($a)->get('/events')->assertSee($v['title']);
        $this->get('/')->assertSee($v['title']);
        auth()->logout();
        $this->get('/')->assertDontSee($v['title']);
        $this->actingAs($a);
        $this->post('/events/1/rsvp', ['action' => 'join'])->assertRedirect();
        $this->post('/events/1/rsvp', ['action' => 'join']);
        $this->assertDatabaseCount('rsvps', 1);
        $this->get('/events')->assertSee('هتحضر')->assertDontSee('الانتظار');
        $this->get('/home')->assertSee('هتحضر');
        $this->actingAs($b)->get('/events')->assertDontSee('هتحضر');
        $this->actingAs($b)->get('/events/1')->assertSee($a->name)->assertDontSee($a->email)->assertSee('هحضر')
            ->assertDontSeeText('الحد الأقصى للحضور');
        $this->actingAs($admin)->post('/admin/events/edit/1', $v + ['capacity' => 1])->assertRedirect();
        $this->actingAs($b)->get('/events/1')->assertSeeText('الحد الأقصى للحضور · 1')->assertSeeText('انضم للانتظار');
        foreach ([$b, $c] as $p) {
            $this->actingAs($p)->post('/events/1/rsvp', ['action' => 'wait'])->assertSessionHasNoErrors();
        }
        $this->actingAs($a)->get('/events/1')->assertDontSee($b->name)->assertSeeText('2 قائمة الانتظار');
        $this->post('/events/1/rsvp', ['action' => 'leave']);
        $this->get('/events/1')->assertSeeText('1 قائمة الانتظار');
        $this->get('/events')->assertDontSee('هتحضر');
        $this->assertDatabaseHas('rsvps', ['user_id' => $b->id, 'state' => 'confirmed']);
        $this->assertDatabaseHas('rsvps', ['user_id' => $c->id, 'state' => 'waiting']);
        $this->actingAs($admin)->post('/admin/events/1/decide', ['action' => 'cancel']);
        $this->assertDatabaseCount('rsvps', 0);
    }

    public function test_moderator_limited_grants_reporting_and_account_deletion()
    {
        $admin = $this->admin();
        $m = $this->user();
        $a = $this->user();
        $b = $this->user();
        $this->actingAs($admin)->post('/admin/access', ['user_id' => $m->id, 'permissions' => ['reports']])->assertSessionHasNoErrors();
        $this->actingAs($m->refresh())->get('/admin/access')->assertForbidden();
        $this->post('/admin/members/'.$b->id, ['action' => 'suspended', 'note' => 'اختبار'])->assertForbidden();
        $this->actingAs($a)->post('/report', ['kind' => 'profile', 'target' => $b->id, 'message' => 'محتوى مخالف']);
        $this->actingAs($m)->get('/admin/reports')->assertOk()->assertDontSee('محتوى مخالف');
        $this->post('/admin/reports/1', ['action' => 'assign']);
        $this->get('/admin/reports')->assertSee('محتوى مخالف');
        $this->actingAs($admin)->get('/admin/reports')->assertDontSee('محتوى مخالف');
        $this->actingAs($m)->post('/admin/reports/1', ['action' => 'close', 'decision' => 'تمت المراجعة'])->assertRedirect();
        $this->actingAs($a)->post('/settings', ['action' => 'delete', 'confirm' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $a->id]);
        $this->actingAs($m)->post('/admin/reports/2', ['action' => 'delete', 'confirm' => 1])->assertForbidden();
        $this->actingAs($admin)->get('/admin/deletion')->assertSee($a->name);
        $this->post('/admin/reports/2', ['action' => 'delete', 'confirm' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $a->id]);
        $this->post('/admin/access', ['user_id' => $m->id]);
        $this->actingAs($m->refresh())->get('/admin/reports')->assertForbidden();
    }

    public function test_terms_badges_and_landing_draft()
    {
        $owner = $this->admin();
        $member = $this->user();
        $this->actingAs($member)->post('/suggest', ['label' => 'Golang', 'kind' => 'skill'])->assertSessionHasNoErrors();
        $this->get('/profile?tab=experience')->assertDontSee('Golang');
        $term = DB::table('terms')->where('label', 'Golang')->first();
        $this->actingAs($owner)->get('/admin/terms')->assertSee('Golang');
        $this->post('/admin/term', ['id' => $term->id, 'kind' => 'skill', 'label' => 'Golang', 'state' => 'active'])->assertSessionHasNoErrors();
        $this->get('/profile?tab=experience')->assertSee('Golang');
        $this->post('/admin/badge', ['name' => 'منظم', 'color' => '#00ABBC', 'icon' => 'star'])->assertSessionHasNoErrors();
        $this->get('/admin/badges')->assertSee('منظم');
        $this->post('/admin/award/'.$member->id, ['action' => 'give', 'badge_id' => 1])->assertRedirect();
        $this->get('/people/'.$member->id)->assertSee('منظم');
        $site = siteDefaults();
        $site['intro']['title'] = 'عنوان تجريبي';
        $payload = ['sections' => collect($site)->except(['cta', 'cards', 'photos'])->all(), 'cta' => 'انضم', 'cards' => $site['cards']];
        $this->post('/admin/content', $payload)->assertSessionHasNoErrors();
        $this->get('/admin/preview')->assertSee('عنوان تجريبي');
        $this->get('/')->assertDontSee('عنوان تجريبي');
        $this->post('/admin/content', ['action' => 'publish', 'version' => hash('sha256', json_encode(setting('draft')))])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('عنوان تجريبي');
    }

    public function test_announcements_require_authorized_audience_and_review()
    {
        $moderator = $this->user(['permissions' => ['send']]);
        $a = $this->user(['profile' => ['specialty' => [3], 'years' => 4, 'city' => 'المنصورة']]);
        $b = $this->user(['profile' => ['specialty' => [3], 'years' => 1, 'city' => 'المنصورة']]);
        $this->actingAs($moderator);
        $v = ['title' => 'لقاء الأعضاء', 'body' => 'موعدنا قريب', 'token' => (string) Str::uuid()];
        $this->post('/admin/news', $v + ['action' => 'send'])->assertForbidden();
        $v += ['specialty' => 3, 'city' => 'المنصورة', 'min' => 2];
        $this->post('/admin/news', $v + ['action' => 'send'])->assertSessionHasErrors();
        $this->post('/admin/news', $v + ['action' => 'preview'])->assertSessionHas('campaign.count', 1);
        $this->get('/admin/news')->assertOk();
        $this->post('/admin/news', $v + ['action' => 'send'])->assertSessionHasNoErrors();
        $this->actingAs($a)->get('/alerts')->assertSee('موعدنا قريب');
        $this->actingAs($b)->get('/alerts')->assertDontSee('موعدنا قريب');
        $this->assertDatabaseCount('announcements', 1);
    }

    public function test_limits_and_expiration()
    {
        $a = $this->user();
        $b = $this->user();
        $c = $this->user();
        $this->actingAs($this->admin())->post('/admin/access', ['limit' => 1])->assertRedirect();
        $req = ['reason' => 'تعاون', 'message' => 'محتاج مساعدة في التسويق'];
        $this->actingAs($a)->post("/connect/$b->id", $req)->assertSessionHasNoErrors();
        $this->post("/connect/$c->id", $req)->assertSessionHasErrors();
        $this->travel(8)->days();
        $this->artisan('mtc:expire')->assertSuccessful();
        $this->assertDatabaseCount('alerts', 2);
        $this->travel(7)->days();
        $this->artisan('mtc:expire')->assertSuccessful();
        $this->assertDatabaseHas('connections', ['state' => 'expired']);
    }

    public function test_push_subscription_lifecycle_and_no_delivery_to_unsubscribed_users()
    {
        Queue::fake();
        $u = $this->user();
        $keys = VAPID::createVapidKeys();
        config(['mtc.vapid' => ['subject' => 'https://community.example.org'] + $keys]);
        $v = ['endpoint' => 'https://fcm.googleapis.com/test', 'keys' => ['p256dh' => $keys['publicKey'], 'auth' => Str::random(22)]];
        $this->actingAs($u)->postJson('/push', $v)->assertNoContent();
        inform($u->id, 'رسالة تجريبية');
        Queue::assertPushed(DeliverPush::class);
        $this->deleteJson('/push')->assertNoContent();
        $this->assertDatabaseCount('subscriptions', 0);
        (new DeliverPush(1))->handle();
    }

    public function test_account_reset_and_suspension()
    {
        Notification::fake();
        $u = $this->user();
        $this->post('/forgot', ['email' => $u->email])->assertRedirect();
        Notification::assertSentTo($u, ResetPassword::class);
        $token = Password::createToken($u);
        $this->post('/reset', ['token' => $token, 'email' => $u->email, 'password' => 'replacement123', 'password_confirmation' => 'replacement123'])->assertRedirect('/login');
        $this->post('/login', ['email' => $u->email, 'password' => 'replacement123'])->assertRedirect('/status');
        $owner = $this->admin();
        $this->actingAs($owner)->post('/admin/members/'.$u->id, ['action' => 'suspended', 'note' => 'تم التعليق'])->assertRedirect();
        $this->actingAs($u->refresh())->get('/home')->assertRedirect('/status');
        $this->get('/status')->assertSee('تم التعليق');
    }

    public function test_owner_can_save_email_and_six_character_password_in_one_step()
    {
        Mail::fake();
        Notification::fake();
        $user = $this->user(['email' => 'owner@mtc.invalid', 'super' => true, 'hidden' => true]);
        $this->actingAs($user)->get('/settings')->assertOk()->assertDontSee('owner_code')->assertDontSee('name="code"', false)->assertSee('minlength="6"', false);
        $data = ['action' => 'owner', 'current_password' => 'password', 'email' => 'owner@example.org', 'password' => 'ab3456', 'password_confirmation' => 'ab3456'];
        $this->post('/settings', ['current_password' => 'wrong'] + $data)->assertSessionHasErrors('current_password');
        $this->post('/settings', ['password' => 'ab345', 'password_confirmation' => 'ab345'] + $data)->assertSessionHasErrors('password');
        $this->post('/settings', ['password_confirmation' => 'wrong'] + $data)->assertSessionHasErrors('password');
        $this->post('/settings', ['action' => 'owner_code'] + $data)->assertSessionHasErrors('action');
        $this->assertSame('owner@mtc.invalid', $user->refresh()->email);
        $this->post('/settings', $data)->assertSessionHasNoErrors()->assertRedirect('/settings');
        $this->assertSame($data['email'], $user->refresh()->email);
        $this->assertTrue(Hash::check('ab3456', $user->password));
        $this->get('/admin/access')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => $data['email'], 'password' => $data['password']])->assertRedirect('/status');
        $this->get('/admin/access')->assertOk();
        $this->post('/settings', $data)->assertForbidden();
        $this->actingAs($this->user())->post('/settings', $data)->assertForbidden();
        Mail::assertNothingSent();
        Notification::assertNothingSent();
    }

    public function test_six_character_boundary_for_registration_change_and_reset()
    {
        Notification::fake();
        $this->get('/register')->assertSee('minlength="6"', false);
        $this->get('/reset/example')->assertSee('minlength="6"', false);
        $five = ['password' => '12345', 'password_confirmation' => '12345'];
        $six = ['password' => '123456', 'password_confirmation' => '123456'];
        $reg = ['agree' => 1, 'email' => 'join@example.test', 'role' => 'Designer', 'whatsapp' => '01012345678', 'name' => 'سمر', 'birthday' => '1990-01-01'];
        $this->post('/register', $reg + $five)->assertSessionHasErrors('password');
        $this->post('/register', $reg + $six)->assertSessionHasNoErrors()->assertRedirect('/');
        $member = User::firstOrFail();
        Notification::assertNothingSent();
        $change = ['action' => 'password', 'current_password' => '123456'];
        $this->post('/settings', $change + $five)->assertSessionHasErrors('password');
        $this->post('/settings', $change + ['password' => 'abcdef', 'password_confirmation' => 'abcdef'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('abcdef', $member->refresh()->password));
        $this->post('/logout');
        $reset = ['token' => Password::createToken($member), 'email' => $member->email];
        $this->post('/reset', $reset + $five)->assertSessionHasErrors('password');
        $this->post('/reset', $reset + $six)->assertSessionHasNoErrors()->assertRedirect('/login');
        $this->assertTrue(Hash::check('123456', $member->refresh()->password));
    }

    public function test_pause_registration_and_retired_verification_links()
    {
        config(['mtc.registration' => false]);
        $this->post('/register')->assertSessionHasErrors('form');
        $this->assertDatabaseCount('users', 0);
        config(['mtc.registration' => true]);
        $password = bin2hex(random_bytes(12));
        $this->post('/register', ['agree' => 1, 'email' => 'join@example.test', 'role' => 'Designer', 'whatsapp' => '01012345678', 'name' => 'سمر', 'password' => $password, 'password_confirmation' => $password, 'birthday' => '1990-01-01'])->assertRedirect('/');
        $this->get('/verify/1/fake')->assertRedirect('/profile');
        $this->post('/verify')->assertStatus(405);
        $this->get('/people')->assertOk();
    }

    private function tab($key, $values = [], $dest = null)
    {
        $version = $this->get('/profile?tab='.$key)->assertOk()->viewData('revision');

        return $this->post('/profile', ['tab' => $key, 'revision' => $version, 'goto' => $dest ?? $key] + $values)->assertSessionHasNoErrors();
    }

    private function publish($values = [])
    {
        $revision = $this->get('/profile?tab=review')->assertOk()->viewData('revision');

        return $this->post('/profile/publish', ['revision' => $revision] + $values);
    }

    public function test_resumable_tabs_keep_unpublished_changes_private()
    {
        $a = $this->user(['email_verified_at' => null, 'profile' => ['role' => 'Previous', 'bio' => 'Published', 'city' => 'Cairo']]);
        $b = $this->user();
        $this->actingAs($a)->get('/home')->assertOk();
        $this->tab('basics', ['role' => 'CTO', 'bio' => 'New private text', 'skill' => [1], 'items' => [['side' => 'need']]], 'exit')->assertRedirect('/home');
        $this->assertSame('Previous', $a->refresh()->p('role'));
        $this->assertStringNotContainsString('New private text', DB::table('profile_drafts')->value('payload'));
        $this->post('/logout');
        $this->post('/login', ['email' => $a->email, 'password' => 'password'])->assertRedirect('/status');
        $this->get('/profile')->assertSee('CTO')->assertSee('New private text');
        $this->tab('experience', ['years' => 16, 'time' => 'Weekends'], 'collaboration');
        $this->get('/profile')->assertViewHas('tab', 'collaboration');
        $this->tab('collaboration', ['items' => [['side' => 'offer', 'kind' => 'استشارة', 'description' => 'Cloud migration', 'payment' => 'free']]]);
        $this->tab('links', ['links' => [['url' => 'https://site.example.org', 'access' => 'members']]]);
        $this->actingAs($b)->get('/people/'.$a->id)->assertSee('Previous')->assertDontSee('New private text')->assertDontSee('Cloud migration')->assertDontSee('site.example.org');
        $this->get('/people?q=CTO')->assertDontSee($a->name);
        $this->get('/profile')->assertDontSee('New private text');
        $this->actingAs($a->refresh())->get('/profile?tab=review')->assertSee('New private text')->assertSee('Cloud migration')->assertSee('site.example.org');
        $this->publish()->assertSessionHasNoErrors()->assertRedirect('/people/'.$a->id);
        $this->assertDatabaseCount('profile_drafts', 0);
        $this->assertSame([], $a->refresh()->p('skill'));
        $this->assertSame('Cairo', $a->p('city'));
        $this->actingAs($b)->get('/people/'.$a->id)->assertSee('CTO')->assertSee('Cloud migration')->assertSee('Consulting')->assertSee('site.example.org');
        $this->get('/people?q=CTO')->assertSee($a->name);
        $this->get('/people?q=Consulting')->assertSee($a->name);
    }

    public function test_executive_terms_search_optional_selection_and_version_checks()
    {
        $a = $this->user(['profile' => ['role' => 'CTO', 'bio' => 'Tech Leader']]);
        $b = $this->user();
        $this->actingAs($a);
        $revision = $this->get('/profile?tab=experience')->assertSee('Engineering Management')->assertSee('Executive Leadership')->assertSee('Technology Strategy')->viewData('revision');
        $id = DB::table('terms')->where('label', 'Executive Leadership')->value('id');
        $this->tab('experience', ['field' => [$id], 'skill' => [DB::table('terms')->where('kind', 'skill')->value('id')]]);
        $this->post('/profile', ['tab' => 'experience', 'revision' => $revision])->assertSessionHasErrors('form');
        $this->tab('experience', ['field' => [$id]]);
        $this->tab('collaboration', ['items' => [['description' => 'Board advisory', 'side' => 'offer']]]);
        $this->publish()->assertSessionHasErrors('form');
        $this->tab('collaboration', ['items' => [['description' => 'Board advisory', 'side' => 'offer', 'payment' => 'private']]]);
        $this->post('/profile/publish', ['revision' => $revision])->assertSessionHasErrors('form');
        $this->publish()->assertSessionHasNoErrors();
        $this->assertSame([], $a->refresh()->p('skill'));
        $this->actingAs($b)->get('/people?q='.urlencode('قيادة تنفيذية'))->assertSee($a->name);
        $this->get('/people?q=Executive')->assertSee($a->name);
    }

    public function test_same_named_cv_replacement_is_private_until_publish_and_changes_links()
    {
        $owner = $this->user();
        $viewer = $this->user();
        $path = '/files/'.$owner->id.'/cv';
        $first = "%PDF-1.4\n%First\n%%EOF";
        $next = "%PDF-1.4\n%Other\n%%EOF";
        $this->actingAs($owner)->post('/profile', ['cv_access' => 'members', 'cv' => UploadedFile::fake()->createWithContent('cv.pdf', $first)] + $this->payload())->assertSessionHasNoErrors();
        $this->publish()->assertSessionHasNoErrors();
        $this->actingAs($owner->refresh());
        $file = $owner->p('cv');
        $profile = $this->get('/people/'.$owner->id)->assertSee($path.'?v=');
        $previous = Str::betweenFirst($profile->getContent(), $path.'?v=', '"');
        $this->tab('files', ['cv_access' => 'members', 'cv' => UploadedFile::fake()->createWithContent('cv.pdf', $next)]);
        $this->get('/profile?tab=files')->assertSee('/profile/files/cv?v=')->assertSee('data-selected-cv');
        $this->get('/people/'.$owner->id)->assertSee('تعديل على الـCV');
        $this->assertSame($next, $this->get('/profile/files/cv')->streamedContent());
        $this->actingAs($viewer)->get('/people/'.$owner->id)->assertDontSee('تعديل على الـCV');
        $this->assertSame($first, $this->get($path)->streamedContent());
        $this->actingAs($owner);
        $this->publish()->assertSessionHasNoErrors();
        $this->assertNotSame($file, $owner->refresh()->p('cv'));
        $profile = $this->actingAs($viewer)->get('/people/'.$owner->id)->assertSee($path.'?v=')->assertDontSee($path.'?v='.$previous);
        $current = Str::betweenFirst($profile->getContent(), $path.'?v=', '"');
        $this->assertNotSame($previous, $current);
        foreach ([$path.'?v='.$current, $path.'?v='.$previous, $path.'?download=1&v='.$current] as $url) {
            $this->assertSame($next, $this->get($url)->assertHeader('Cache-Control', 'no-store, private')->streamedContent());
        }
    }

    public function test_stale_draft_discards_the_staged_file_and_keeps_the_existing_cv()
    {
        $user = $this->user(['profile' => ['cv' => 'people/1/current.pdf']]);
        Storage::disk('local')->put('people/1/current.pdf', 'original');
        $this->actingAs($user)->post('/profile', [
            'tab' => 'files', 'revision' => 'obsolete',
            'cv' => UploadedFile::fake()->createWithContent('upload.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertSessionHasErrors('form');
        $this->assertSame(['people/1/current.pdf'], Storage::disk('local')->allFiles('people'));
        $this->assertSame('original', Storage::disk('local')->get('people/1/current.pdf'));
    }

    public function test_private_draft_files_and_replacement()
    {
        $u = $this->user(['profile' => ['cv' => 'people/1/old.pdf', 'cv_access' => 'members', 'role' => 'CTO', 'bio' => 'Preview member']]);
        $b = $this->user();
        Storage::disk('local')->put('people/1/old.pdf', 'old');
        $this->actingAs($u);
        $this->tab('files', ['cv_access' => 'hidden', 'cv' => UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\n%%EOF")]);
        $this->get('/profile/files/cv')->assertOk();
        $this->actingAs($b)->get('/profile/files/cv')->assertNotFound();
        $this->get('/files/'.$u->id.'/cv')->assertOk();
        Storage::disk('local')->assertExists('people/1/old.pdf');
        $this->actingAs($u);
        $this->tab('collaboration', ['items' => [['description' => 'Advice', 'side' => 'need']]]);
        $this->publish()->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing('people/1/old.pdf');
        $this->actingAs($b)->get('/files/'.$u->id.'/cv')->assertNotFound();
    }

    public function test_hidden_owner_can_explicitly_publish_and_applicants_cannot_bypass_review()
    {
        $a = $this->admin();
        $this->actingAs($a)->post('/profile', $this->payload() + ['action' => 'save'])->assertRedirect('/profile?tab=review');
        $this->assertTrue($a->refresh()->hidden);
        $this->publish(['visibility' => 'visible', 'available' => 1])->assertSessionHasNoErrors();
        $this->assertFalse($a->refresh()->hidden);
        $this->assertTrue($a->available);
        $applicant = $this->user(['state' => 'revise', 'email_verified_at' => null]);
        $this->actingAs($applicant)->post('/profile', $this->payload())->assertSessionHasNoErrors();
        $this->publish(['visibility' => 'visible', 'consent' => 1])->assertRedirect('/status');
        $this->get('/events')->assertOk();
        $this->post('/profile/publish')->assertRedirect();
        $this->assertSame('pending', $applicant->refresh()->state);
        $this->post('/profile', ['tab' => 'basics'])->assertForbidden();
    }

    public function test_owner_can_change_login_address_again_without_a_code_or_password_change()
    {
        Notification::fake();
        $owner = $this->user(['email' => 'owner@example.test', 'super' => true, 'profile' => ['contact' => 'work@example.test']]);
        $member = $this->user();
        $input = ['action' => 'login_email', 'email' => 'Next@Example.Test', 'current_password' => 'password'];
        $this->actingAs($member)->get('/settings')->assertDontSee('id="login-email"', false);
        $this->post('/settings', $input)->assertForbidden();
        $this->actingAs($owner)->get('/settings')->assertSee('id="login-email"', false);
        $this->post('/settings', ['current_password' => 'nope'] + $input)->assertSessionHasErrors('current_password');
        $this->post('/settings', ['email' => $member->email] + $input)->assertSessionHasErrors('email');
        $this->assertSame('owner@example.test', $owner->refresh()->email);
        $this->post('/settings', $input)->assertSessionHasNoErrors()->assertRedirect('/settings');
        $this->assertSame('next@example.test', $owner->refresh()->email);
        $this->assertSame('work@example.test', $owner->p('contact'));
        $this->get('/admin/access')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => 'owner@example.test', 'password' => 'password'])->assertSessionHasErrors();
        $this->post('/login', ['email' => 'next@example.test', 'password' => 'password'])->assertRedirect('/status');
        $this->get('/admin')->assertRedirect('/admin/dashboard');
        $this->post('/settings', ['email' => 'another@example.test'] + $input)->assertSessionHasNoErrors();
        Notification::assertNothingSent();
    }

    public function test_directory_matches_mentoring_terms_and_only_shows_active_public_listings()
    {
        $this->get('/')->assertSee('wrap stats community-totals');
        $viewer = $this->user();
        $person = $this->user();
        $data = ['user_id' => $person->id, 'kind' => 'توجيه مهني', 'created_at' => now()];
        foreach ([['offer', 'برنامج عام', false, true], ['need', 'محتوى سري', true, true], ['offer', 'عرض قديم', false, false]] as [$side,$description,$private,$active]) {
            DB::table('listings')->insert($data + compact('side', 'description', 'private', 'active') + ['payment' => $side === 'offer' ? 'free' : null]);
        }
        $this->actingAs($viewer);
        foreach (['منتور', 'مينتور', 'Mentoring', 'توجيه مهني'] as $term) {
            $this->get('/people?q='.urlencode($term).'&payment=free')->assertOk()->assertSee($person->name)
                ->assertSee('بيقدّم')->assertSee('برنامج عام')->assertSee('Free')->assertSee('متاح للتواصل')
                ->assertDontSee('محتوى سري')->assertDontSee('عرض قديم')->assertDontSee('<details open', false);
        }
        $this->get('/people?side=need')->assertDontSee($person->name);
        $this->get('/home')->assertSee('برنامج عام')->assertDontSee('محتوى سري')->assertDontSee('عرض قديم');
    }

    public function test_editor_has_only_continue_and_exit_for_each_edit_step()
    {
        $this->actingAs($this->user());
        foreach (['basics' => 'experience', 'experience' => 'collaboration', 'collaboration' => 'files', 'files' => 'links', 'links' => 'review'] as $tab => $next) {
            $page = $this->get('/profile?tab='.$tab)->assertOk()
                ->assertSee('name="goto" value="'.$next.'">حفظ ومتابعة', false)
                ->assertSee('name="goto" value="exit">حفظ وخروج', false)
                ->assertDontSee('حفظ التاب');
            $this->assertSame(2, substr_count($page->getContent(), 'name="goto"'));
            $this->tab($tab, [], $next)->assertRedirect('/profile?tab='.$next);
        }
    }

    public function test_whatsapp_defaults_to_egypt_without_country_selector()
    {
        $member = $this->user(['profile' => ['bio' => 'Test', 'role' => 'CTO']]);
        $this->actingAs($member)->get('/profile?tab=basics')->assertDontSee('phone_region')->assertDontSee('دولة رقم WhatsApp');
        foreach (['01012345678', '1012345678', '201012345678', '٠١٠١٢٣٤٥٦٧٨', '۰۱۰۱۲۳۴۵۶۷۸', '+20 101-234-5678', '00201012345678'] as $number) {
            $this->tab('basics', ['whatsapp' => $number], 'experience')->assertRedirect('/profile?tab=experience');
            $this->get('/profile?tab=basics')->assertSee('value="+201012345678"', false);
        }
        foreach (['0101234', '010123456781', '01012x345678'] as $bad) {
            $this->assertNull(internationalPhone($bad));
        }
        $this->tab('collaboration', ['items' => [['side' => 'need', 'description' => 'Advice on business planning']]]);
        $this->publish()->assertSessionHasNoErrors();
        $this->assertSame('+201012345678', $member->refresh()->whatsapp);
    }

    public function test_phone_country_and_incomplete_collaboration_draft()
    {
        $this->assertSame('+12025550102', internationalPhone('00 1 (202) 555-0102'));
        $this->assertSame('+201012345678', internationalPhone('01012345678'));
        $this->assertNull(internationalPhone('01012', 'EG'));
        $this->assertNull(internationalPhone('+12025550102', 'EG'));
        $user = $this->user();
        $this->actingAs($user);
        $this->tab('basics', ['name' => 'أحمد', 'role' => 'CTO', 'bio' => 'خبرة في بناء الشركات', 'whatsapp' => '٠١٠١٢٣٤٥٦٧٨']);
        $version = $this->get('/profile?tab=basics')->assertSee('+201012345678')->viewData('revision');
        $this->from('/profile?tab=basics')->post('/profile?tab=basics', ['tab' => 'basics', 'revision' => $version, 'whatsapp' => '01012'])->assertSessionHasErrors('whatsapp');
        $this->get('/profile?tab=basics')->assertSee('راجع الرقم')->assertSee('aria-invalid="true"', false);
        $item = ['side' => 'offer', 'kind' => 'توجيه مهني', 'description' => 'جلسة استشارية'];
        $this->tab('collaboration', ['items' => [$item]]);
        $this->get('/profile?tab=collaboration')->assertSee('اختار المقابل لكل خدمة')->assertSee('ناقص بيانات');
        $this->publish()->assertSessionHasErrors();
        $this->tab('collaboration', ['items' => [$item + ['payment' => 'free']]]);
        $this->get('/profile?tab=collaboration')->assertDontSee('ناقص بيانات')->assertSee('راجع المطلوب وانشر');
        $this->publish()->assertSessionHasNoErrors();
        $this->assertSame('+201012345678', $user->refresh()->whatsapp);
    }

    public function test_request_error_preserves_text_and_withdrawal_shows_retry_date()
    {
        $a = $this->user();
        $b = $this->user();
        $url = '/people/'.$b->id;
        $bad = 'رسالة فيها 01012345678';
        $this->actingAs($a)->from($url)->post('/connect/'.$b->id, ['message' => $bad, 'reason' => 'استشارة', 'connect_form' => 1])->assertSessionHasErrors('message');
        $this->get($url)->assertSee($bad)->assertSee('aria-describedby="message-error"', false)->assertSee('احذف بيانات التواصل');
        $msg = ['message' => 'هل يناسبك نتناقش في المشروع', 'reason' => 'استشارة'];
        $this->post('/connect/'.$b->id, $msg)->assertSessionHasNoErrors();
        $this->get('/connections')->assertSee('٣٠ يوم')->assertSee('احتفظ بالطلب');
        $this->post('/connections/1', ['action' => 'withdrawn'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee(MemberProfile::number(startsOn(now()->addDays(30))))->assertDontSee('إرسال طلب التواصل');
        $this->post('/connect/'.$b->id, $msg)->assertSessionHasErrors();
        $this->travel(31)->days();
        $this->get($url)->assertSee('إرسال طلب التواصل');
        $this->post('/connect/'.$b->id, $msg)->assertSessionHasNoErrors();
    }

    public function test_bell_shows_only_my_latest_five_without_marking_any_as_read()
    {
        $member = $this->user(['state' => 'pending']);
        $other = $this->user();
        $url = '/alerts?recent=1';
        $xhr = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->get($url, $xhr)->assertRedirect('/login');
        $this->actingAs($member)->get('/status')->assertSee('class="alert-menu"', false)->assertSee('عرض كل الإشعارات');
        $this->get($url, $xhr)->assertOk()->assertSee('لسه مفيش إشعارات.');
        foreach (range(1, 7) as $n) {
            inform($member->id, 'Notice '.$n, '/status', '<b>Preview</b>');
        }
        DB::table('alerts')->where('id', 6)->update(['seen' => now()]);
        inform($other->id, 'Other account');
        $recent = $this->get($url, $xhr)->assertOk()->assertSee('data-recent-alerts="6"', false)
            ->assertSeeInOrder(['Notice 7', 'Notice 6', 'Notice 5', 'Notice 4', 'Notice 3'])
            ->assertSee('/alerts/7/open')->assertSee('<b>Preview</b>')->assertDontSee('<b>Preview</b>', false)
            ->assertDontSee('Notice 2')->assertDontSee('Other account')->assertDontSee('تحديد الكل كمقروء');
        $this->assertTrue($recent->headers->hasCacheControlDirective('no-store'));
        $this->assertSame(6, DB::table('alerts')->where('user_id', $member->id)->whereNull('seen')->count());
        $this->get('/alerts')->assertSee('تحديد الكل كمقروء')->assertSee('Notice 1');
        $this->post('/alerts/7/open')->assertRedirect('/status');
        $this->get($url, $xhr)->assertSee('data-recent-alerts="5"', false);
        $this->actingAs($this->user(['state' => 'suspended']))->get($url, $xhr)->assertRedirect('/status');
    }

    public function test_open_one_notification_and_keep_other_accounts_and_unread_items_unchanged()
    {
        $a = $this->user();
        $b = $this->user();
        inform($a->id, 'الطلب الأول', '/connections');
        inform($a->id, 'الثاني');
        inform($b->id, 'خاص');
        $this->actingAs($a)->get('/alerts')->assertSee('/alerts/1/open')->assertDontSee('/alerts/3/open');
        $this->post('/alerts/3/open')->assertNotFound();
        $this->post('/alerts/1/open')->assertRedirect('/connections');
        $this->assertSame(1, DB::table('alerts')->where('user_id', $a->id)->whereNull('seen')->count());
        $this->post('/alerts/read')->assertRedirect();
        $this->assertSame(0, DB::table('alerts')->where('user_id', $a->id)->whereNull('seen')->count());
        $this->assertDatabaseHas('alerts', ['id' => 3, 'seen' => null]);
    }

    public function test_review_counts_are_scoped_to_authorized_sections()
    {
        $reviewer = $this->user(['permissions' => ['review']]);
        $this->user(['state' => 'pending']);
        $this->actingAs($reviewer)->get('/admin/members')->assertOk()->assertSee('كل أقسام الإدارة')->assertViewHas('counts', ['members' => 1])->assertDontSee('/admin/reports');
        $this->get('/admin/reports')->assertForbidden();
    }

    public function test_preset_and_custom_links_preserve_privacy_across_drafts_and_publish()
    {
        $a = $this->user(['profile' => ['role' => 'CTO', 'bio' => 'خبرة في التدريب', 'links' => [
            ['label' => 'linkedin', 'url' => 'https://linkedin.com/in/example', 'access' => 'members'],
            ['label' => 'My Portfolio', 'url' => 'https://portfolio.example.test', 'access' => 'contacts'],
        ]]]);
        $this->actingAs($a)->get('/profile?tab=links')->assertOk()
            ->assertSeeInOrder(['LinkedIn', 'Facebook', 'Instagram', 'GitHub', 'Website', 'Other'])
            ->assertSee('value="LinkedIn" selected', false)->assertSee('value="Other" selected', false)
            ->assertSee('value="My Portfolio"', false);
        $this->tab('collaboration', ['items' => $this->payload()['items']]);
        $links = [
            ['type' => 'GitHub', 'label' => 'stale', 'url' => 'https://github.com/example', 'access' => 'members'],
            ['type' => 'Other', 'label' => 'My Portfolio', 'url' => 'https://portfolio.example.test', 'access' => 'contacts'],
            ['type' => 'Other', 'url' => 'https://my-site.example.test', 'access' => 'hidden'],
        ];
        $this->tab('links', ['links' => $links]);
        $this->get('/profile?tab=links')->assertSee('value="GitHub" selected', false)->assertSee('My Portfolio')->assertDontSee('stale');
        $this->publish()->assertSessionHasNoErrors();
        $this->assertSame(['GitHub', 'My Portfolio', 'Other'], array_column($a->refresh()->p('links'), 'label'));
        $this->get('/people/'.$a->id)->assertSee('My Portfolio')->assertSee('my-site.example.test')->assertSee('جهات اتصالي فقط');
        $this->actingAs($this->user())->get('/people/'.$a->id)->assertSee('github.com/example')->assertDontSee('My Portfolio')->assertDontSee('my-site.example.test');
        $revision = $this->actingAs($a)->get('/profile?tab=links')->viewData('revision');
        $links[0]['type'] = 'Unsupported';
        $this->post('/profile', compact('revision', 'links') + ['tab' => 'links'])->assertSessionHasErrors('links.0.type');
    }

    public function test_profile_shows_published_registrations_in_time_order_with_waitlist_only_for_the_owner()
    {
        $a = $this->user(['joined_at' => '2025-06-05 12:30:00', 'profile' => ['role' => 'CTO', 'city' => 'المنصورة', 'years' => 15, 'bio' => 'خبرة في التدريب']]);
        $b = $this->user();
        $this->freezeTime();
        foreach ([
            ['انتهى اليوم', 'published', 'confirmed', 0],
            ['لقاء أقدم', 'published', 'confirmed', -48],
            ['مستمر الآن', 'published', 'confirmed', 1],
            ['لقاء قادم', 'published', 'confirmed', 48],
            ['انتظار فقط', 'published', 'waiting', -10],
            ['لقاء ملغي', 'cancelled', 'confirmed', -20],
            ['لقاء غير منشور', 'draft', 'confirmed', -32],
            ['تسجيل ملغي', 'published', null, -23],
        ] as [$title,$state,$status,$hours]) {
            $ends = now()->addHours($hours);
            $id = DB::table('events')->insertGetId(compact('title', 'state', 'ends') + ['author' => $b->id, 'starts' => $ends->copy()->subHours(2), 'description' => 'تجربة', 'place' => 'المنصورة', 'created_at' => now()]);
            if ($status) {
                DB::table('rsvps')->insert(['user_id' => $a->id, 'event_id' => $id, 'state' => $status, 'created_at' => now()->subDays(8)]);
            }
        }
        foreach ([$a, $b] as $viewer) {
            $page = $this->actingAs($viewer)->get('/people/'.$a->id)->assertOk()->assertSee('المسمى الوظيفي')->assertSee('تاريخ الانضمام')
                ->assertSee('٥ يونيو ٢٠٢٥')->assertSee('سنوات الخبرة')->assertSee('نبذة')
                ->assertSeeInOrder(['مناسبات مسجّل فيها', 'مستمر الآن', 'لقاء قادم', 'انتهى اليوم', 'لقاء أقدم'])->assertSee('href="/events/1"', false)
                ->assertSee('data-phase-filter="next"', false)->assertSee('data-phase-filter="past"', false)
                ->assertDontSee('لقاء ملغي')->assertDontSee('لقاء غير منشور')->assertDontSee('تسجيل ملغي');
            $viewer->is($a) ? $page->assertSee('انتظار فقط') : $page->assertDontSee('انتظار فقط');
        }
        $this->get('/people/'.$b->id)->assertDontSee('انتهى اليوم');
        $this->travel(61)->minutes();
        $this->get('/people/'.$a->id)->assertSee('مستمر الآن');
    }

    public function test_settings_put_profile_first_and_only_reopen_the_editor_with_errors()
    {
        $owner = $this->admin();
        $this->actingAs($owner)->get('/settings')->assertOk()->assertSeeInOrder(['تعديل البروفايل', 'حفظ الخصوصية', 'بيانات الدخول', $owner->email, 'كلمة المرور'])
            ->assertDontSee('id="login-email"  open', false)->assertDontSee('id="login-password"  open', false);
        $this->from('/settings')->post('/settings', ['action' => 'login_email', 'email' => 'new@example.test', 'current_password' => 'bad'])->assertSessionHasErrors('current_password');
        $this->get('/settings')->assertSee('id="login-email"  open', false)->assertDontSee('id="login-password"  open', false);
        $this->post('/settings', ['action' => 'password', 'current_password' => 'bad'])->assertSessionHasErrors();
        $this->get('/settings')->assertSee('id="login-password"  open', false)->assertDontSee('id="login-email"  open', false);
    }

    public function test_published_profile_appears_in_own_directory_and_latest_members_without_republishing()
    {
        $owner = $this->admin();
        $this->actingAs($owner)->get('/people')->assertSee('بروفايلك مخفي من الدليل')->assertViewHas('people', fn ($rows) => $rows->total() === 0);
        $this->post('/profile', $this->payload())->assertSessionHasNoErrors();
        $this->publish(['visibility' => 'visible', 'available' => 1])->assertSessionHasNoErrors();
        $owner->refresh();
        $this->actingAs($owner);
        foreach (['/people', '/people?q='.urlencode($owner->name), '/people?payment=free'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('people', fn ($rows) => $rows->total() === 1 && $rows->first()->is($owner))
                ->assertSee('1 نتيجة')->assertSee('>أنت</span>', false)->assertSee('عرض البروفايل')
                ->assertDontSee('سر خاص')->assertDontSee('بروفايلك مخفي من الدليل');
        }
        $this->get('/home')->assertSee('>أنت</span>', false)->assertDontSee('سر خاص');
        $this->get('/people?payment=paid')->assertViewHas('people', fn ($rows) => $rows->total() === 0)->assertDontSee('>أنت</span>', false);
        $this->get('/people/'.$owner->id)->assertSee('تعديل البروفايل')->assertDontSee('إرسال طلب التواصل');
        $viewer = $this->user();
        $this->actingAs($viewer)->get('/people?q='.urlencode($owner->name))->assertSee($owner->name)->assertDontSee('>أنت</span>', false);
        $this->actingAs($owner)->post('/settings', ['hidden' => 'on'])->assertSessionHasNoErrors();
        $this->actingAs($owner->refresh())->get('/people')->assertDontSee('>أنت</span>', false)->assertSee('بروفايلك مخفي من الدليل');
        $this->actingAs($viewer)->get('/people')->assertDontSee($owner->name)->assertViewHas('people', fn ($rows) => $rows->total() === 1);
    }

    public function test_own_directory_card_does_not_override_blocks_or_pending_membership()
    {
        $viewer = $this->user();
        $blocked = $this->user();
        $this->user(['state' => 'pending']);
        $this->actingAs($viewer)->post('/block/'.$blocked->id)->assertRedirect('/settings');
        foreach ([$viewer, $blocked] as $person) {
            $this->actingAs($person)->get('/people')->assertViewHas('people', fn ($rows) => $rows->total() === 1 && $rows->first()->is($person));
        }
    }

    public function test_private_image_version_survives_navigation_and_changes_only_with_upload_or_session()
    {
        $disk = Storage::disk('local');
        $bytes = file_get_contents(public_path('assets/icon-192.png'));
        $disk->put('people/1/test.png', $bytes);
        $disk->put('people/1/cover.png', $bytes);
        $disk->put('people/1/test.pdf', "%PDF-1.4\n%%EOF");
        $owner = $this->user(['profile' => ['picture' => 'people/1/test.png', 'cover' => 'people/1/cover.png', 'cv' => 'people/1/test.pdf', 'cv_access' => 'members', 'role' => 'CTO', 'bio' => 'Published']]);
        $viewer = $this->user();
        $this->actingAs($owner);
        $this->withCookie(config('session.cookie'), session()->getId());
        $url = function () use ($owner) {
            $page = $this->get('/home')->assertOk();
            $this->assertTrue($page->headers->hasCacheControlDirective('no-store'));
            $this->assertSame(1, preg_match('~src="(/files/'.$owner->id.'/picture\\?[^"]+)"~', $page->getContent(), $match));

            return html_entity_decode($match[1]);
        };
        $avatar = $url();
        $this->get('/people')->assertSee($avatar);
        $owner->updated_at = now()->addMinute();
        $owner->save();
        $this->get('/settings')->assertSee($avatar);
        $first = $this->get($avatar)->assertOk();
        $this->assertTrue($first->headers->hasCacheControlDirective('private'));
        $this->assertSame(1800, $first->baseResponse->getMaxAge());
        $this->assertSame($bytes, $first->streamedContent());
        $tag = $first->baseResponse->getEtag();
        $this->assertNotEmpty($tag);
        $this->get($avatar, ['If-None-Match' => $tag])->assertStatus(304)->assertHeaderMissing('Content-Length')->assertHeader('ETag', $tag);
        $this->get('/files/'.$owner->id.'/cv?size=avatar')->assertHeader('Cache-Control', 'no-store, private')->assertHeaderMissing('ETag');
        $this->get('/profile/files/cv')->assertHeader('Cache-Control', 'no-store, private');
        $cover = '/files/'.$owner->id.'/cover?v='.imageVersion('people/1/cover.png');
        $this->get('/people/'.$owner->id)->assertSee($cover);
        $this->get($cover)->assertOk()->assertHeader('Cache-Control', 'max-age=1800, must-revalidate, private');
        $this->get('/profile/files/cover?v='.imageVersion('people/1/cover.png'))->assertOk()->assertHeader('Cache-Control', 'max-age=1800, must-revalidate, private');
        $disk->put(AvatarPreview::path('people/1/test.png'), $bytes);
        $this->tab('files', ['picture' => UploadedFile::fake()->createWithContent('new.png', $bytes)]);
        $this->assertSame($avatar, $url());
        $this->tab('collaboration', ['items' => [['side' => 'need', 'description' => 'Advice']]]);
        $this->publish()->assertSessionHasNoErrors();
        $disk->assertMissing(AvatarPreview::path('people/1/test.png'));
        $this->actingAs($owner->refresh());
        $replacement = $url();
        $this->assertNotSame($avatar, $replacement);
        $this->get($replacement, ['If-None-Match' => $tag])->assertOk();
        $this->get($avatar)->assertHeader('Cache-Control', 'must-revalidate, no-cache, private');
        $this->post('/logout')->assertHeader('Clear-Site-Data', '"cache"');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($replacement)->assertRedirect('/login');
        $this->actingAs($viewer)->get('/people')->assertDontSee($replacement);
        $this->post('/block/'.$owner->id);
        $this->get($replacement, ['If-None-Match' => $tag])->assertNotFound();
    }

    public function test_gallery_and_event_images_revalidate_after_visibility_checks()
    {
        $bytes = file_get_contents(public_path('assets/icon-192.png'));
        Storage::disk('local')->put('gallery/test.png', $bytes);
        $site = siteDefaults();
        $site['gallery']['visible'] = true;
        $site['photos'] = ['gallery/test.png'];
        setSetting('site', $site);
        $this->get('/')->assertSee('photo-viewer')->assertSee('/gallery/test.png');
        $etag = $this->get('/gallery/test.png')->assertOk()->baseResponse->getEtag();
        $this->get('/gallery/test.png', ['If-None-Match' => $etag])->assertStatus(304);
        $site['gallery']['visible'] = false;
        setSetting('site', $site);
        $this->get('/gallery/test.png', ['If-None-Match' => $etag])->assertNotFound();
        $user = $this->user();
        Storage::disk('local')->put('events/test.png', $bytes);
        $id = DB::table('events')->insertGetId(['author' => $user->id, 'title' => 'Sample', 'state' => 'published', 'cover' => 'events/test.png', 'starts' => now()->addDay(), 'ends' => now()->addDays(2), 'description' => 'Event', 'place' => 'Cairo', 'created_at' => now()]);
        $this->withCookie(config('session.cookie'), session()->getId());
        $page = $this->actingAs($user)->get('/events');
        $url = '/events/'.$id.'/cover?v='.imageVersion('events/test.png');
        $page->assertSee($url);
        $this->get('/events/'.$id)->assertSee($url);
        $tag = $this->get($url)->assertOk()->assertHeader('Cache-Control', 'max-age=1800, must-revalidate, private')->baseResponse->getEtag();
        $this->get($url, ['If-None-Match' => $tag])->assertStatus(304);
        DB::table('events')->where('id', $id)->update(['state' => 'cancelled']);
        $this->get($url, ['If-None-Match' => $tag])->assertNotFound();
    }

    public function test_public_home_metadata_and_sitemap_exclude_private_paths()
    {
        $page = $this->get('/?utm_source=test')->assertOk()->assertSee('property="og:title"', false)->assertSee('application/ld+json')->assertSee('summary_large_image')->assertSee('assets/share-community.jpg')->assertSee('rel="canonical" href="'.url('/').'"', false);
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('assets/share-community.jpg')), 0, 2));
        $this->get('/sitemap.xml')->assertOk()->assertSee('/register')->assertDontSee('/login')->assertDontSee('/people')->assertSee('/events');
        $this->get('/login')->assertSee('noindex, nofollow');
        $this->get('/register')->assertSee('og:image');
    }

    public function test_public_profile_is_opt_in_selective_and_revocable()
    {
        $person = $this->user(['name' => 'Secret Person', 'profile' => ['picture' => 'people/1/pic.png', 'role' => 'Product lead', 'bio' => 'Confidential intro', 'contact' => 'hidden@example.com', 'links' => [['access' => 'members', 'url' => 'https://open.example.com', 'label' => 'Website'], ['access' => 'contacts', 'url' => 'https://closed.example.com', 'label' => 'Private']]]]);
        Storage::disk('local')->put('people/1/pic.png', file_get_contents(public_path('assets/icon-192.png')));
        foreach ([['Safe request', false, true], ['Private request', true, true], ['Paused request', false, false]] as [$description,$private,$active]) {
            DB::table('listings')->insert(compact('description', 'private', 'active') + ['user_id' => $person->id, 'side' => 'need', 'kind' => 'Advice', 'created_at' => now()]);
        }
        $path = '/u/sample-person';
        $save = '/settings/sharing';
        $this->get($path)->assertNotFound();
        $this->actingAs($person)->get('/settings')->assertOk()->assertSee('تفعيل رابط عام')->assertDontSee('Copy Link');
        $this->post($save, ['enabled' => 1, 'fields' => ['whatsapp']])->assertSessionHasErrors('fields.0');
        $this->post($save, ['enabled' => 1, 'fields' => ['role', 'picture', 'need', 'link_'.hash('sha256', 'https://open.example.com')], 'slug' => 'sample-person'])->assertRedirect('/settings#sharing')->assertSessionHasNoErrors();
        $this->assertSame(url($path), $person->refresh()->shareUrl());
        $this->get('/people/'.$person->id)->assertSee('Share Profile')->assertSee('Copy Link');
        auth()->logout();
        $this->get('/')->assertDontSee($path);
        $this->get('/sitemap.xml')->assertDontSee($path);
        $page = $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Product lead')->assertSee('Safe request')->assertSee('open.example.com')->assertDontSee('closed.example.com')->assertDontSee('Secret Person')->assertDontSee('Confidential intro')->assertDontSee('Private request')->assertDontSee('Paused request')->assertDontSee('hidden@example.com')->assertDontSee($person->email)->assertDontSee($person->whatsapp)->assertDontSee('people/1/pic.png')->assertDontSee('/files/');
        $image = $page->viewData('image');
        $photo = $page->viewData('profile')['picture'];
        $this->assertStringContainsString('/card-', $image);
        $this->get($path.'/cover-'.str_repeat('1', 20).'.jpg')->assertNotFound();
        if (extension_loaded('gd')) {
            $this->assertSame([1200, 630], array_slice(getimagesizefromstring($this->get($image)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->getContent()), 0, 2));
            $this->get($photo)->assertOk();
        }
        $this->actingAs($person->refresh())->post($save, ['enabled' => 1, 'indexed' => 1, 'featured' => 1, 'fields' => ['name', 'bio']])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertSee('Secret Person')->assertDontSee('Product lead');
        $this->get($path)->assertSee('Confidential intro')->assertSee('ProfilePage')->assertDontSee('Product lead')->assertDontSee('open.example.com');
        $this->get($image)->assertNotFound();
        $this->get($photo)->assertNotFound();
        $this->get('/sitemap.xml')->assertSee($path);
        $this->actingAs($person->refresh())->post($save, [])->assertSessionHasNoErrors();
        $this->get($path)->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($path);
        $this->actingAs($person->refresh())->post($save, ['enabled' => 1, 'fields' => ['name']])->assertSessionHasNoErrors();
        $this->post('/settings', ['hidden' => 'on']);
        $this->get($path)->assertNotFound();
        $this->assertNull($person->refresh()->share_fields);
    }

    public function test_event_upload_preview_visibility_and_maybe_responses()
    {
        $admin = $this->admin();
        $a = $this->user();
        $b = $this->user();
        $v = ['title' => 'Public date only', 'place' => 'Private venue', 'description' => 'Secret session', 'starts' => now()->addDay()->toDateTimeString(), 'ends' => now()->addDays(2)->toDateTimeString(), 'capacity' => 1];
        $this->actingAs($admin)->post('/admin/events/edit', $v + ['cover_selected' => '1'])->assertSessionHasErrors('cover');
        $this->assertDatabaseCount('events', 0);
        $upload = new UploadedFile(public_path('assets/icon-192.png'), 'cover.png', 'image/png', 0, true);
        $this->post('/admin/events/edit', $v + ['cover_selected' => '1', 'cover' => $upload])->assertSessionHasNoErrors();
        $this->post('/admin/events/1/decide', ['action' => 'publish']);
        $this->get('/admin/events/edit/1')->assertSee('/events/1/cover?v=');
        $this->get('/')->assertSee('/events/1/cover?v=');
        auth()->logout();
        $this->get('/')->assertDontSee($v['title']);
        $this->get('/meetups/1/cover')->assertNotFound();
        $this->actingAs($admin)->post('/admin/events/edit/1', $v + ['preview_control' => 1, 'public_preview' => 1])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertSee($v['title'])->assertSee('/meetups/1/cover')->assertDontSee($v['place'])->assertDontSee($v['description']);
        if (extension_loaded('gd')) {
            $this->get('/meetups/1/cover')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }
        $this->get('/events/1')->assertOk()->assertSee($v['place'])->assertSee($v['description'])->assertDontSee('name="share_reply"', false);
        $this->actingAs($a)->post('/events/1/rsvp', ['action' => 'maybe'])->assertSessionHasNoErrors();
        $this->get('/events')->assertSee('يمكن أحضر');
        $this->get('/events/1')->assertSee('answer-confirmed')->assertSee('answer-maybe')->assertSee('answer-declined')
            ->assertSee('aria-pressed="true" class="answer-maybe"', false)->assertSee('lucide-circle-check')->assertSee('lucide-circle-help')->assertSee('lucide-x');
        $this->actingAs($b)->get('/events/1')->assertDontSee($a->name);
        $this->post('/events/1/rsvp', ['action' => 'join'])->assertSessionHasNoErrors();
        $this->actingAs($a)->post('/events/1/rsvp', ['action' => 'wait']);
        $this->actingAs($b)->post('/events/1/rsvp', ['action' => 'declined']);
        $this->get('/home')->assertSee('مش هحضر');
        $this->assertDatabaseHas('rsvps', ['user_id' => $a->id, 'state' => 'confirmed']);
        $this->assertDatabaseHas('rsvps', ['user_id' => $b->id, 'state' => 'declined']);
        $this->travel(3)->days();
        $this->get('/people/'.$b->id)->assertDontSee($v['title']);
        $this->get('/people/'.$a->id)->assertSee($v['title']);
        $this->get('/meetups/1/cover')->assertNotFound();
    }

    private function galleryVersion()
    {
        $live = setting('site', siteDefaults());

        return hash('sha256', json_encode([$live, setting('draft', $live)]));
    }

    public function test_gallery_upload_review_publish_and_remove_are_separate_from_other_content()
    {
        $admin = $this->admin();
        $writer = $this->user(['permissions' => ['content']]);
        $publisher = $this->user(['permissions' => ['publishSite']]);
        $url = '/admin/gallery';
        $draft = siteDefaults();
        $draft['intro']['title'] = 'Unpublished headline';
        setSetting('draft', $draft);
        $version = $this->galleryVersion();
        $file = fn () => new UploadedFile(public_path('assets/icon-192.png'), 'photo.png', 'image/png', 0, true);
        $this->actingAs($this->user())->get($url)->assertForbidden();
        $this->post($url, ['version' => $version, 'action' => 'save'])->assertForbidden();
        $this->actingAs($writer)->get($url)->assertSee('gallery-files')->assertDontSee('حفظ ونشر المعرض');
        $this->post($url, ['version' => $version, 'action' => 'save_publish'])->assertForbidden();
        $this->post($url, ['version' => $version, 'action' => 'save', 'expected' => 1])->assertSessionHasErrors('form');
        $this->post($url, ['version' => $version, 'action' => 'save', 'photos' => [UploadedFile::fake()->create('invalid.txt', 2, 'text/plain')]])->assertSessionHasErrors('photos.0');
        $this->post($url, ['version' => $version, 'action' => 'save', 'visible' => 1, 'caption' => 'June meetup', 'expected' => 2, 'photos' => [$file(), $file()]])->assertRedirect($url)->assertSessionHasNoErrors();
        $paths = setting('draft')['photos'];
        $this->assertCount(2, $paths);
        $this->get('/admin/preview')->assertSee('June meetup');
        $this->get('/'.$paths[0])->assertNotFound();
        $this->actingAs($publisher)->post($url, ['version' => $version, 'action' => 'publish'])->assertSessionHasErrors('form');
        $this->post($url, ['version' => $this->galleryVersion(), 'action' => 'publish'])->assertSessionHasNoErrors();
        $this->get('/'.$paths[0])->assertOk();
        $this->get('/')->assertSee('June meetup')->assertDontSee('Unpublished headline');
        $this->assertSame('Unpublished headline', setting('draft')['intro']['title']);
        $this->actingAs($admin)->post($url, ['action' => 'save_publish', 'version' => $this->galleryVersion(), 'visible' => 1, 'remove' => [0], 'photos' => [$file()], 'captions' => [1 => 'December meetup']])->assertSessionHasNoErrors();
        $this->assertCount(2, setting('site')['photos']);
        $this->get('/'.$paths[0])->assertNotFound();
        $this->get('/'.$paths[1])->assertOk();
        $this->get('/')->assertSee('December meetup');
    }

    public function test_device_push_targets_only_the_current_device_and_separates_announcement_from_private_details()
    {
        $sender = $this->mock(DevicePush::class);
        $a = $this->user();
        $b = $this->user();
        $keys = VAPID::createVapidKeys();
        config(['mtc.vapid' => ['subject' => 'https://community.example.org'] + $keys]);
        $device = ['endpoint' => 'https://web.push.apple.com/example', 'keys' => ['p256dh' => $keys['publicKey'], 'auth' => Str::random(22)]];
        $probe = ['endpoint' => $device['endpoint'], 'test' => (string) Str::uuid()];
        $this->actingAs($a)->get('/alerts')->assertSee('إرسال إشعار تجريبي لجهازي')->assertSee('تثبيت التطبيق');
        $this->postJson('/push', $device)->assertNoContent();
        $this->postJson('/push/status', $probe)->assertJson(['enabled' => true]);
        $sender->shouldReceive('send')->once()->withArgs(fn ($row, $data) => $row->user_id === $a->id && $data['test'] === $probe['test'])->andReturn(true);
        $this->postJson('/push/test', $probe)->assertNoContent();
        $this->actingAs($b)->postJson('/push/status', $probe)->assertJson(['enabled' => false]);
        $this->postJson('/push/test', $probe)->assertStatus(410);
        $this->assertDatabaseCount('alerts', 0);
        $this->actingAs($a)->postJson('/push', ['endpoint' => 'https://fcm.googleapis.com/android'] + $device)->assertNoContent();
        Queue::fake();
        inform($a->id, 'Private title', '/alerts', 'Private body');
        (new DeliverPush(1))->handle();
        Queue::assertPushed(DeliverPush::class, fn ($job) => $job->deviceId === 2);
        $sender->shouldReceive('send')->once()->withArgs(fn ($row, $data) => $row->id === 1 && $data === ['id' => 1])->andReturn(true);
        (new DeliverPush(1, 1))->handle();
        inform($a->id, 'Title', '/alerts', 'Hello members', 15);
        $sender->shouldReceive('send')->once()->withArgs(fn ($row, $data) => $row->id === 2 && $data['title'] === 'Title' && $data['body'] === 'Hello members')->andReturn(true);
        (new DeliverPush(2, 2))->handle();
        $this->deleteJson('/push', $probe)->assertNoContent();
        $this->assertDatabaseCount('subscriptions', 1);
        $this->postJson('/push/test', $probe)->assertStatus(410);
    }

    public function test_webpush_request_uses_real_sender_with_isolated_http_transport()
    {
        $key = VAPID::createVapidKeys();
        config(['mtc.vapid' => ['subject' => 'https://community.example.org'] + $key]);
        $auth = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        $payload = ['endpoint' => 'https://fcm.googleapis.com/test-only', 'keys' => ['auth' => $auth, 'p256dh' => VAPID::createVapidKeys()['publicKey']]];
        $device = (object) ['id' => 1, 'payload' => encrypt(json_encode($payload))];
        $transport = new MockHandler([new Response(201), new Response(410)]);
        $sender = new DevicePush(new Client(['handler' => $transport]));
        $this->assertTrue($sender->send($device, ['title' => 'DTC Connect', 'body' => 'اختبار الإشعارات']));
        $this->assertSame('aes128gcm', $transport->getLastRequest()->getHeaderLine('Content-Encoding'));
        $this->assertTrue($transport->getLastRequest()->hasHeader('Authorization'));
        $this->assertFalse($sender->send($device, ['test' => (string) Str::uuid()]));
    }

    public function test_company_directory_approval_search_and_media_privacy()
    {
        $this->get('/companies')->assertRedirect('/login');
        $owner = $this->user();
        $peer = $this->user();
        $reviewer = $this->user(['permissions' => ['reviewCompanies']]);
        $this->actingAs($this->user(['state' => 'pending']))->get('/companies')->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->actingAs($owner)->get('/companies/edit')->assertOk()->assertSee('name="specialties"', false)->assertSee('LinkedIn');
        $v = ['name' => 'Nile Labs', 'specialties' => 'AI، Web, AI، تطوير', 'city' => 'المنصورة', 'address' => 'المشاية', 'website' => 'https://example.org', 'phone' => '01012345678', 'whatsapp' => '1012345678', 'links' => [['type' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/nile']]];
        $file = fn () => new UploadedFile(public_path('assets/icon-192.png'), 'brand.png', 'image/png', 0, true);
        $this->post('/companies/edit', $v + ['logo' => $file(), 'cover' => $file()])->assertSessionHasNoErrors()->assertRedirect('/companies?mine=1');
        $company = Company::firstOrFail();
        $this->assertSame(['AI', 'Web', 'تطوير'], $company->pending['specialties']);
        $this->assertNull($company->published);
        $path = '/companies/'.$company->id;
        $this->get('/companies?mine=1')->assertOk()->assertSee('Nile Labs')->assertSee('قيد المراجعة');
        $this->get($path)->assertOk()->assertSee('wa.me/201012345678');
        $pending = $company->mediaUrl('pending', 'cover');
        $this->get($pending)->assertOk();
        $publish = ['revision' => 1, 'action' => 'publish'];
        $this->actingAs($peer)->get('/companies')->assertOk()->assertDontSee('Nile Labs');
        $this->get($pending)->assertNotFound();
        $this->get($path)->assertNotFound();
        $this->get('/companies/edit/'.$company->id)->assertNotFound();
        $this->post('/companies/edit/'.$company->id, $v + ['revision' => 1])->assertNotFound();
        $this->get('/admin/companies')->assertForbidden();
        $this->post($path.'/decide', $publish)->assertForbidden();
        $this->actingAs($reviewer)->get('/admin/companies?pending=1')->assertOk()->assertSee('Nile Labs')->assertSee('اعتماد ونشر');
        $this->get($pending)->assertOk();
        $this->post($path.'/decide', $publish)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('alerts', ['user_id' => $owner->id, 'path' => $path]);
        $this->actingAs($peer)->get('/companies?'.http_build_query(['q' => 'nile', 'city' => 'المنصورة', 'specialty' => 'تطوير']))->assertOk()->assertSee('Nile Labs');
        $this->get('/companies?specialty=Hardware')->assertDontSee('Nile Labs');
        $this->get($path)->assertOk()->assertSee('tel:+201012345678')->assertSee('www.linkedin.com/company/nile')->assertSee('المشاية');
        $logo = $company->refresh()->mediaUrl('published', 'logo');
        $this->get($logo)->assertOk();
        $this->get($pending)->assertNotFound();
        $this->actingAs($owner)->get('/companies/edit/'.$company->id)->assertOk()->assertSee('Nile Labs');
        $this->post('/companies/edit/'.$company->id, ['name' => 'Secret Revision', 'revision' => 2, 'logo' => $file(), 'remove_cover' => 1] + $v)->assertSessionHasNoErrors();
        $this->get($path)->assertOk()->assertSee('Secret Revision')->assertSee('Nile Labs');
        $draft = $company->refresh()->mediaUrl('pending', 'logo');
        $this->actingAs($peer)->get($path)->assertOk()->assertSee('Nile Labs')->assertDontSee('Secret Revision');
        $this->get('/companies?q=Secret')->assertDontSee('Nile Labs')->assertDontSee('Secret Revision');
        $this->get($draft)->assertNotFound();
        $this->get($logo)->assertOk();
        $this->actingAs($reviewer)->post($path.'/decide', $publish)->assertSessionHasErrors('form');
        $this->post($path.'/decide', ['revision' => 3] + $publish)->assertRedirect();
        $this->actingAs($peer)->get($path)->assertOk()->assertSee('Secret Revision')->assertDontSee('Nile Labs');
        $this->get($logo)->assertNotFound();
        $this->assertNull($company->refresh()->published['cover']);
        $this->get($company->mediaUrl('published', 'logo'))->assertOk();
        $this->actingAs($owner)->post($path.'/decide', ['revision' => 4, 'action' => 'archive'])->assertRedirect();
        $this->actingAs($peer)->get($path)->assertNotFound();
        $this->get('/companies')->assertDontSee('Secret Revision');
    }

    public function test_company_moderation_and_visibility()
    {
        $owner = $this->user(['permissions' => ['reviewCompanies']]);
        $other = $this->user();
        $admin = $this->admin();
        $v = ['name' => 'Example Design', 'specialties' => 'Design'];
        $this->actingAs($owner)->post('/companies/edit', $v)->assertSessionHasNoErrors();
        $id = Company::firstOrFail()->id;
        $url = "/companies/$id/decide";
        $this->post($url, ['revision' => 1, 'action' => 'publish'])->assertForbidden();
        $this->actingAs($admin)->post($url, ['revision' => 1, 'action' => 'revise'])->assertSessionHasErrors('note');
        $this->post($url, ['revision' => 1, 'action' => 'revise', 'note' => 'وضّح تخصص الشركة'])->assertRedirect();
        $this->actingAs($owner)->get("/companies/$id")->assertSee('وضّح تخصص الشركة');
        $this->post('/companies/edit/'.$id, ['revision' => 2] + $v)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post($url, ['revision' => 3, 'action' => 'rejected', 'note' => 'مكررة'])->assertRedirect();
        $this->actingAs($other)->get("/companies/$id")->assertNotFound();
        $this->actingAs($owner)->get('/companies?mine=1')->assertSee('مرفوضة');
        $this->post('/companies/edit/'.$id, ['revision' => 4] + $v)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post($url, ['revision' => 5, 'action' => 'publish'])->assertRedirect();
        $this->actingAs($other)->get("/companies/$id")->assertOk();
        DB::table('blocks')->insert(['user_id' => $owner->id, 'target' => $other->id]);
        $this->get("/companies/$id")->assertNotFound();
        $this->get('/companies')->assertDontSee('Example Design');
        $owner->state = 'suspended';
        $owner->save();
        $this->actingAs($this->user())->get("/companies/$id")->assertNotFound();
    }

    public function test_company_invalid_data_is_never_published()
    {
        $this->actingAs($this->user())->post('/companies/edit', ['website' => 'javascript:alert(1)', 'links' => [['type' => 'Unknown', 'url' => 'data:text/html,test']]])->assertSessionHasErrors(['website', 'name', 'specialties', 'links.0.type', 'links.0.url']);
        $v = ['name' => 'Example', 'specialties' => 'Business'];
        $this->post('/companies/edit', $v + ['logo' => UploadedFile::fake()->create('logo.pdf', 50, 'application/pdf')])->assertSessionHasErrors('logo');
        $this->post('/companies/edit', $v + ['phone' => 'abc'])->assertSessionHasErrors('phone');
        $this->post('/companies/edit', ['specialties' => '، ,'] + $v)->assertSessionHasErrors('form');
        $this->assertDatabaseCount('companies', 0);
    }

    public function test_people_search_arabic_spelling_english_jobs_and_skills()
    {
        $viewer = $this->admin();
        $skills = DB::table('terms')->whereIn('label', ['Laravel', 'React'])->pluck('id')->all();
        $this->assertCount(2, $skills);
        $person = $this->user(['name' => 'أحـمَد', 'profile' => ['role' => 'Software Engineer', 'city' => 'المنصورة', 'skill' => $skills]]);
        $other = $this->user(['name' => 'آخر', 'profile' => ['role' => 'Marketing Manager', 'city' => 'Mansoura']]);
        $this->actingAs($viewer);
        foreach (['مبرمج', 'مطور', 'مُطَوِّر', 'مهندس برمجيات', 'احمد', 'لارافيل', 'ريأكت', 'REACT', 'مبرمج لارافيل', 'مطور المنصوره', 'أحمد لارافيل'] as $term) {
            $this->get('/people?'.http_build_query(['q' => $term]))->assertOk()
                ->assertViewHas('people', fn ($people) => $people->pluck('id')->all() === [$person->id]);
        }
        foreach (['المنصوره', 'المنصورة', 'Mansoura'] as $city) {
            foreach (['q', 'city'] as $key) {
                $this->get('/people?'.http_build_query([$key => $city]))->assertViewHas('people', fn ($people) => $people->total() === 2);
            }
        }
        $this->get('/people?q='.urlencode('مسوق'))->assertSee($other->name)->assertDontSee($person->name);
        $this->get('/people?q='.urlencode('.*'))->assertViewHas('people', fn ($people) => ! $people->total());
        $this->get('/people?q='.urlencode('مصمم'))->assertViewHas('people', fn ($people) => ! $people->total());
    }

    public function test_empty_search_recommends_only_available_terms_with_filters()
    {
        $viewer = $this->admin();
        $skills = DB::table('terms')->where('kind', 'skill')->pluck('id', 'label');
        $person = $this->user(['profile' => ['skill' => [$skills['Laravel'], $skills['React']], 'city' => 'المنصورة']]);
        $this->user(['hidden' => true, 'profile' => ['skill' => [$skills['Figma']], 'city' => 'المنصورة']]);
        $blocked = $this->user(['profile' => ['skill' => [$skills['Python']], 'city' => 'المنصورة']]);
        DB::table('blocks')->insert(['user_id' => $viewer->id, 'target' => $blocked->id]);
        $this->user(['profile' => ['skill' => [$skills['Flutter']], 'city' => 'Cairo']]);
        $page = $this->actingAs($viewer)->get('/people?q=Laravell&city=Mansoura&page=4')
            ->assertOk()->assertViewHas('suggestions', ['Laravel', 'React'])->assertSee('/people?q=Laravel&amp;city=Mansoura', false);
        foreach ($page->viewData('suggestions') as $label) {
            $this->get('/people?q='.urlencode($label).'&city=Mansoura')->assertSee($person->name);
        }
        $this->get('/people?city=Nowhere&q=Laravell')->assertViewHas('suggestions', [])->assertSee('جرّب من غير فلاتر');
    }

    public function test_pending_profile_can_complete_skills_and_photo_without_resubmission()
    {
        $submitted = now()->subHours(4)->toDateTimeString();
        $id = DB::table('terms')->where('label', 'Laravel')->value('id');
        $user = $this->user(['state' => 'pending', 'profile' => ['submitted_at' => $submitted, 'role' => 'Engineer']]);
        $revision = $this->actingAs($user)->get('/status')->assertOk()->assertSee('خلال يوم')->assertSee('/alerts#device-notifications')
            ->assertSee('name="picture"', false)->assertSee('Laravel')->viewData('revision');
        $this->post('/status/profile', ['revision' => $revision, 'skill' => [999999]])->assertSessionHasErrors('skill.0');
        $this->post('/status/profile', ['revision' => $revision, 'picture' => UploadedFile::fake()->create('invalid.pdf', 12, 'application/pdf')])->assertSessionHasErrors('picture');
        $this->post('/status/profile', ['revision' => $revision, 'picture' => new UploadedFile(public_path('assets/icon-192.png'), 'picture.png', 'image/png', 0, true),
            'skill' => [$id], 'role' => 'Other', 'state' => 'active', 'name' => 'Other'])->assertSessionHasNoErrors()->assertRedirect('/status');
        $user->refresh();
        $this->assertSame('pending', $user->state);
        $this->assertSame($submitted, $user->p('submitted_at'));
        $this->assertSame('Engineer', $user->p('role'));
        $this->assertSame([$id], $user->p('skill'));
        Storage::disk('local')->assertExists($user->p('picture'));
        $this->post('/status/profile', ['revision' => $revision, 'edit_skills' => 1])->assertSessionHasErrors('form');
        $this->get('/people')->assertOk();
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/members/'.$user->id, ['revision' => $revision, 'action' => 'active'])->assertSessionHasErrors('form');
        $this->assertSame('pending', $user->refresh()->state);
        $this->get('/admin/members/'.$user->id)->assertSee('Laravel')->assertSee('/files/'.$user->id.'/picture');
        $this->post('/admin/members/'.$user->id, ['action' => 'active'])->assertRedirect('/admin/members');
        $this->actingAs($user->refresh())->post('/status/profile', ['revision' => $revision, 'edit_skills' => 1])->assertRedirect('/status');
        $this->assertSame([$id], $user->refresh()->p('skill'));
        $this->get('/alerts')->assertSee('حالة عضويتك');
    }

    public function test_last_visit_and_profile_view_privacy_and_deduplication()
    {
        $owner = $this->user();
        $viewer = $this->user();
        $other = $this->user();
        $path = '/people/'.$owner->id;
        $this->actingAs($owner)->get($path)->assertSee('مشاهدات البروفايل');
        $this->actingAs($viewer)->get($path, ['Purpose' => 'prefetch'])->assertOk();
        $this->assertNull($viewer->refresh()->last_visit_at);
        $this->assertSame(0, $owner->refresh()->profile_views);
        $this->get($path)->assertOk()->assertDontSee('مشاهدات البروفايل')->assertDontSee('آخر زيارة');
        $this->get($path)->assertOk();
        $this->assertSame(1, $owner->refresh()->profile_views);
        $first = $viewer->refresh()->last_visit_at;
        $this->assertNotNull($first);
        $this->travel(5)->minutes();
        $this->get('/people')->assertOk();
        $this->assertTrue($viewer->refresh()->last_visit_at->gt($first));
        $this->get($path);
        $this->assertSame(1, $owner->refresh()->profile_views);
        $this->actingAs($other)->get($path);
        $this->assertSame(2, $owner->refresh()->profile_views);
        $this->travel(26)->minutes();
        $this->actingAs($viewer)->get($path);
        $this->assertSame(3, $owner->refresh()->profile_views);
        DB::table('blocks')->insert(['user_id' => $owner->id, 'target' => $viewer->id]);
        $this->travel(31)->minutes();
        $this->get($path)->assertNotFound();
        $this->assertSame(3, $owner->refresh()->profile_views);
        $this->get('/admin/members')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/members')->assertSee('آخر زيارة')->assertSee(startsOn($viewer->refresh()->last_visit_at));
        $this->get('/admin/members/'.$viewer->id)->assertSee('آخر زيارة')->assertSee(startsOn($viewer->last_visit_at));
    }

    public function test_member_profile_order_preview_and_service_request()
    {
        $ids = DB::table('terms')->where('kind', 'skill')->take(7)->pluck('id')->all();
        $owner = $this->user(['name' => 'ندى أحمد', 'profile' => ['role' => 'Senior Product Designer', 'city' => 'المنصورة', 'years' => 8, 'bio' => 'بصمم واجهات للموبايل وبساعد الفرق تطوّر منتجاتها.', 'skill' => $ids, 'links' => [
            ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/in/demo', 'access' => 'members'],
            ['label' => 'Behance', 'url' => 'https://behance.net/demo', 'access' => 'members'],
            ['label' => 'Secret', 'url' => 'https://private.example.org', 'access' => 'contacts'],
        ]]]);
        $visitor = $this->user(['profile' => ['skill' => [$ids[0]]]]);
        foreach ([['offer', 'مراجعة تصميم تطبيقك واقتراح تحسينات لتجربة المستخدم', false], ['need', 'مساعدة في تطوير موقع لعرض أعمالي', false], ['need', 'Private request', true]] as [$side,$description,$private]) {
            DB::table('listings')->insert(compact('side', 'description', 'private') + ['user_id' => $owner->id, 'kind' => 'استشارة', 'active' => true, 'payment' => 'free', 'created_at' => now()]);
        }
        $path = '/people/'.$owner->id;
        $this->actingAs($owner)->get($path)->assertOk()->assertSee('شوفه زي الأعضاء')->assertSee('صورة شخصية')->assertSee('Private request')->assertSee('private.example.org');
        $this->get($path.'?preview=1')->assertOk()->assertSee('معاينة لعضو')->assertDontSee('Private request')->assertDontSee('private.example.org')->assertDontSee('مشاهدات البروفايل')->assertDontSee('إرسال طلب التواصل');
        $page = $this->actingAs($visitor)->get($path)->assertOk()
            ->assertSeeInOrder(['ندى أحمد', 'Senior Product Designer', 'المنصورة', '٨ سنين خبرة', 'تاريخ الانضمام', 'نظرة عامة', 'نبذة', 'الخبرة والمهارات', 'أقدر أساعدك في إيه؟', 'اطلب الخدمة دي'])
            ->assertSee('بينكم اهتمام مشترك')->assertSee('data-reason="طلب خدمة · مراجعة تصميم', false)->assertSee('mobile-connect')
            ->assertSee('brand-linkedin')->assertSee('brand-behance')->assertDontSee('عرض الكل')->assertDontSee('مناسبات مسجّل فيها')
            ->assertDontSee('private.example.org')->assertDontSee('Private request')->assertDontSee('نماذج الأعمال');
        $sidebar = Str::between($page->getContent(), 'class="stack profile-sidebar"', '</aside>');
        $this->assertStringNotContainsString('<details', $sidebar);
        $this->assertSame(7, substr_count(Str::between($page->getContent(), 'class="expertise-skill"', '</dd>'), '<bdi'));
        $this->get($path.'?preview=1')->assertDontSee('معاينة لعضو')->assertDontSee('private.example.org');
    }

    public function test_all_expertise_appears_in_overview_with_time_and_authorized_contact_details_in_sidebar()
    {
        $profile = ['time' => 'مساء الخميس', 'links' => [
            ['label' => 'GitHub', 'url' => 'https://github.com/contacts-only', 'access' => 'contacts'],
            ['label' => 'Website', 'url' => 'https://hidden.example.org', 'access' => 'hidden'],
        ]];
        foreach (['skill', 'specialty', 'field', 'industry'] as $kind) {
            $profile[$kind] = DB::table('terms')->where('kind', $kind)->take(2)->pluck('id')->all();
        }
        $owner = $this->user(['whatsapp' => '+201012345678', 'profile' => $profile]);
        $viewer = $this->user();
        $path = '/people/'.$owner->id;
        $this->actingAs($viewer)->get($path)->assertOk()
            ->assertDontSee('id="contact-info"', false)->assertDontSee('wa.me/201012345678')
            ->assertDontSee($owner->email)->assertDontSee('contacts-only')->assertDontSee('hidden.example.org');
        DB::table('connections')->insert(['sender' => $owner->id, 'recipient' => $viewer->id, 'pair' => pairKey($viewer->id, $owner->id), 'state' => 'accepted', 'reason' => 'Work', 'message' => 'Sample private message', 'created_at' => now()]);
        $page = $this->get($path)->assertOk()->assertSee('github.com/contacts-only')->assertDontSee('hidden.example.org')
            ->assertSeeInOrder(['الخبرة والمهارات',
                'class="expertise-skill"', 'class="expertise-specialty"', 'class="expertise-field"', 'class="expertise-industry"',
                'class="stack profile-sidebar"', 'وقت مناسب للتعاون', 'مساء الخميس', 'id="contact-info"', 'wa.me/201012345678', 'mailto:'.$owner->email, '</aside>'], false);
        $sidebar = Str::between($page->getContent(), 'class="stack profile-sidebar"', '</aside>');
        $this->assertStringNotContainsString('<details', $sidebar);
        $this->assertSame(8, substr_count(Str::between($page->getContent(), '<dl class="expertise">', '</dl>'), '<bdi class="tag">'));
    }

    public function test_portfolio_lifecycle_access_and_visibility()
    {
        $owner = $this->user();
        $viewer = $this->user();
        $root = '/people/'.$owner->id;
        $form = ['title' => 'Demo App', 'url' => 'https://example.org/work', 'access' => 'contacts'];
        $this->actingAs($owner)->get('/profile/work')->assertOk();
        $this->post('/profile/work', ['url' => 'javascript:demo'] + $form)->assertSessionHasErrors(['url', 'image']);
        $this->post('/profile/work', $form + ['image' => new UploadedFile(public_path('assets/icon-192.png'), 'work.png', 'image/png', 0, true)])->assertSessionHasNoErrors()->assertRedirect('/profile/work');
        $item = DB::table('portfolio_items')->first();
        $edit = '/profile/work/'.$item->id;
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($root)->assertOk()->assertSee('Demo App');
        $image = $root.'/work/'.$item->id.'?v='.imageVersion($item->image);
        $this->get($image)->assertOk();
        $this->get($edit)->assertOk()->assertSee('Demo App');
        $this->get($root.'?preview=1')->assertDontSee('Demo App');
        $this->actingAs($viewer)->get($root)->assertDontSee('Demo App');
        $this->get($image)->assertNotFound();
        $this->post($edit, ['action' => 'delete', 'revision' => $item->revision])->assertNotFound();
        $this->get($edit)->assertNotFound();
        DB::table('connections')->insert(['sender' => $owner->id, 'recipient' => $viewer->id, 'pair' => pairKey($viewer->id, $owner->id), 'state' => 'accepted', 'reason' => 'Work', 'message' => 'Sample private message', 'created_at' => now()]);
        $this->get($image)->assertOk();
        $this->get($root)->assertSee('Demo App');
        $this->actingAs($owner)->post($edit, ['revision' => $item->revision, 'access' => 'hidden'] + $form)->assertSessionHasNoErrors();
        $this->actingAs($viewer)->get($image)->assertNotFound();
        $this->get($root)->assertDontSee('Demo App');
        $revision = DB::table('portfolio_items')->value('revision');
        $this->actingAs($owner)->post($edit, ['revision' => $revision, 'access' => 'members'] + $form)->assertSessionHasNoErrors();
        $this->get($root.'?preview=1')->assertSee('Demo App');
        $this->post($edit, ['revision' => $item->revision, 'action' => 'delete'])->assertSessionHasErrors('form');
        $this->post($edit, ['revision' => DB::table('portfolio_items')->value('revision'), 'action' => 'delete'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('portfolio_items', 0);
        $this->get($image)->assertNotFound();
    }

    public function test_profile_connections_respect_opt_out_and_both_block_lists()
    {
        $owner = $this->user();
        $visitor = $this->user();
        $path = '/people/'.$owner->id;
        foreach (['Visible Contact', 'Blocked By Visitor', 'Blocked By Owner', 'Pending Contact', 'Hidden Contact', 'Opted Out'] as $name) {
            $friend = $this->user(['name' => $name, 'profile' => ['role' => 'Product Designer'], 'hidden' => $name === 'Hidden Contact', 'hide_connections' => $name === 'Opted Out']);
            DB::table('connections')->insert(['sender' => $friend->id, 'recipient' => $owner->id, 'pair' => pairKey($owner->id, $friend->id), 'state' => $name === 'Pending Contact' ? 'pending' : 'accepted', 'reason' => 'Work', 'message' => 'Personal message', 'created_at' => now()]);
            if (str_starts_with($name, 'Blocked')) {
                DB::table('blocks')->insert(['user_id' => $name === 'Blocked By Visitor' ? $visitor->id : $owner->id, 'target' => $friend->id]);
            }
            if ($name === 'Visible Contact') {
                $visible = $friend;
            }
        }
        $this->actingAs($visitor)->get($path)->assertSee('id="connections"', false)->assertSee('Visible Contact')->assertSee('Product Designer')
            ->assertDontSee($visible->email)->assertDontSee('Personal message')->assertDontSee('Blocked By Visitor')->assertDontSee('Blocked By Owner')
            ->assertDontSee('Hidden Contact')->assertDontSee('Pending Contact')->assertDontSee('Opted Out');
        $this->actingAs($owner)->post('/settings', ['available' => 1, 'hide_connections' => 1])->assertSessionHasNoErrors();
        $this->actingAs($visitor)->get($path)->assertDontSee('Visible Contact')->assertDontSee('id="connections"', false);
        $this->get('/people/'.$visible->id)->assertDontSee($owner->name);
        $this->actingAs($owner->refresh())->get('/connections')->assertSee('Visible Contact');
        $this->post('/settings', ['available' => 1, 'hide_connections' => 0])->assertSessionHasNoErrors();
        $this->actingAs($visitor)->get($path)->assertSee('Visible Contact');
    }

    public function test_profile_shows_only_this_members_published_contributions_and_visible_links()
    {
        $skill = DB::table('terms')->where('label', 'Laravel')->value('id');
        $owner = $this->user(['profile' => ['role' => 'CTO & Product Engineering Lead', 'city' => 'Mansoura', 'years' => 15, 'skill' => [$skill], 'links' => [
            ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/demo', 'access' => 'members'],
            ['label' => 'Facebook', 'url' => 'https://www.facebook.com/demo', 'access' => 'members'],
            ['label' => 'Website', 'url' => 'https://example.com/demo', 'access' => 'members'],
            ['label' => 'Instagram', 'url' => 'https://instagram.com/hidden-demo', 'access' => 'hidden'],
            ['label' => 'GitHub', 'url' => 'https://github.com/demo', 'access' => 'contacts'],
        ]]]);
        $visitor = $this->user();
        $path = '/people/'.$owner->id;
        $this->actingAs($visitor)->get($path)->assertOk()->assertDontSee('id="member-opportunities"', false)->assertDontSee('id="member-companies"', false);
        $this->get('/people/'.$visitor->id)->assertDontSee('class="stack profile-sidebar"', false);
        foreach (['published', 'pending', 'closed', 'rejected', 'other'] as $state) {
            $author = $state === 'other' ? $visitor : $owner;
            $values = ['user_id' => $author->id, 'state' => $state === 'other' ? 'published' : $state, 'created_at' => now(), 'published_at' => now()->subDay()];
            $opportunity = ['title' => 'Offer-'.$state, 'kind' => 'توظيف', 'payment' => 'paid'];
            $company = ['name' => 'Company-'.$state, 'city' => 'Alexandria', 'specialties' => ['Cloud'], 'logo' => 'people/demo/logo.png'];
            $published = ! in_array($state, ['pending', 'rejected']);
            DB::table('opportunities')->insert($values + ['published' => $published ? json_encode($opportunity) : null, 'pending' => json_encode(['title' => 'Secret offer'])]);
            $values['state'] = match ($state) {
                'published' => 'pending','closed' => 'archived',default => $values['state']
            };
            DB::table('companies')->insert($values + ['published' => $published ? json_encode($company) : null, 'pending' => json_encode(['name' => 'Secret company'])]);
        }
        $this->get($path)->assertOk()->assertSeeInOrder(['class="member-role"', 'CTO &amp; Product Engineering Lead', 'class="member-meta"', 'Mansoura', '١٥ سنة خبرة', 'class="member-socials"', 'brand-linkedin', 'brand-facebook', 'https://example.com/demo'], false)
            ->assertSee('class="stack profile-main"', false)->assertSee('Laravel')
            ->assertSee('Offer-published')->assertSee('Company-published')->assertSee('Cloud')->assertSee('/companies/1/media/published/logo')
            ->assertSee('href="/opportunities/1"', false)->assertSee('href="/companies/1"', false)
            ->assertDontSee('hidden-demo')->assertDontSee('github.com/demo')->assertDontSee('Secret offer')->assertDontSee('Secret company')
            ->assertDontSee('Company-closed')->assertDontSee('Company-other')->assertDontSee('Offer-other')->assertDontSee('Offer-closed');
        $this->actingAs($owner)->get($path)->assertSee('إدارة الفرص')->assertSee('إدارة الشركات')->assertSee('brand-instagram')->assertSee('brand-github');
        $this->get($path.'?preview=1')->assertSee('Company-published')->assertSee('Offer-published')->assertDontSee('Secret offer')->assertDontSee('Secret company')
            ->assertDontSee('إدارة الشركات')->assertDontSee('إدارة الفرص')->assertDontSee('hidden-demo')->assertDontSee('github.com/demo');
        DB::table('blocks')->insert(['user_id' => $owner->id, 'target' => $visitor->id]);
        $this->actingAs($visitor)->get($path)->assertNotFound();
    }

    public function test_profile_contribution_pagination_preserves_other_sections_and_preview()
    {
        $owner = $this->user();
        foreach (range(1, 5) as $i) {
            $values = ['user_id' => $owner->id, 'state' => 'published', 'published_at' => now()->subDays(6 - $i), 'created_at' => now()->subDays(7)];
            DB::table('opportunities')->insert($values + ['published' => json_encode(['title' => 'Post-'.$i, 'kind' => 'توظيف', 'payment' => 'free'])]);
            DB::table('companies')->insert($values + ['published' => json_encode(['name' => 'Brand-'.$i, 'specialties' => ['Design']])]);
        }
        $path = '/people/'.$owner->id.'?preview=1';
        $page = $this->actingAs($owner)->get($path)->assertOk()->assertSeeInOrder(['Post-5', 'Post-4', 'Post-3', 'Post-2'])->assertDontSee('Post-1')->assertSee('Brand-5');
        $next = $page->viewData('opportunities')->nextPageUrl();
        $this->assertStringContainsString('preview=1', $next);
        $this->assertStringContainsString('#member-opportunities', $next);
        $nextCompany = $this->get($next)->assertOk()->assertSee('Post-1')->assertDontSee('Post-5')->assertSee('Brand-5')->viewData('companies')->nextPageUrl();
        $this->get($nextCompany)->assertOk()->assertSee('Post-1')->assertSee('Brand-1')->assertDontSee('Brand-5')->assertDontSee('إدارة الشركات');
    }
}
