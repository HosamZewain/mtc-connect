<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberQueueTest extends TestCase
{
    use RefreshDatabase;

    private function member(?string $number = null, array $fields = []): User
    {
        return User::factory()->create($fields + ['state' => 'active', 'hidden' => false, 'whatsapp' => $number,
            'profile' => ['role' => 'Engineer', 'bio' => 'Professional bio']])->refresh();
    }

    private function meetup(User $owner, array $fields = []): int
    {
        return DB::table('events')->insertGetId($fields + ['author' => $owner->id, 'title' => 'Test Meetup',
            'place' => 'Mansoura', 'description' => 'Round table', 'starts' => now()->addDay(),
            'ends' => now()->addDays(2), 'state' => 'published', 'capacity' => 1]);
    }

    private function reserve(int $event, User $member, string $state = 'waiting'): int
    {
        return DB::table('rsvps')->insertGetId(['event_id' => $event, 'user_id' => $member->id, 'state' => $state]);
    }

    public function test_promotion_skips_missing_and_invalid_numbers_but_retains_queue_order(): void
    {
        $host = $this->member();
        $id = $this->meetup($host);
        $this->reserve($id, $host, 'confirmed');
        $missing = $this->member();
        $first = $this->reserve($id, $missing);
        $invalid = $this->reserve($id, $this->member('+442079460018'));
        $next = $this->member('+201012345678');
        $this->reserve($id, $next);
        $last = $this->reserve($id, $this->member('+201010000000'));
        $url = "/events/$id/rsvp";
        $this->actingAs($host)->post($url, ['action' => 'leave'])->assertSessionHasNoErrors();
        foreach ([$first, $invalid, $last] as $key) {
            $this->assertDatabaseHas('rsvps', ['id' => $key, 'state' => 'waiting']);
        }
        $this->assertDatabaseHas('rsvps', ['user_id' => $next->id, 'state' => 'confirmed']);
        $this->assertDatabaseCount('alerts', 1);
        $this->assertDatabaseHas('alerts', ['user_id' => $next->id]);
        $this->actingAs($missing)->get("/events/$id")->assertSee('ترتيبك محفوظ');
        $this->post($url, ['action' => 'complete', 'whatsapp' => '123'])->assertSessionHasErrors('whatsapp');
        $this->post($url, ['action' => 'complete', 'whatsapp' => '01012345679'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('rsvps', ['id' => $first, 'state' => 'waiting']);
        $this->actingAs($next)->post($url, ['action' => 'maybe'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('rsvps', ['id' => $first, 'state' => 'confirmed']);
        $this->assertDatabaseCount('alerts', 2);
    }

    public function test_saving_phone_rechecks_open_seats_across_upcoming_meetups_only(): void
    {
        $user = $this->member();
        $event = $this->meetup($user);
        $this->reserve($event, $user);
        $this->reserve($this->meetup($user, ['capacity' => null]), $user);
        $past = $this->reserve($this->meetup($user, ['starts' => now()->subDay(), 'ends' => now()->subHour()]), $user);
        $this->actingAs($user)->post("/events/$event/rsvp", ['action' => 'complete', 'whatsapp' => '01012345678'])
            ->assertSessionHas('ok', 'اتحفظت بياناتك واتأكد مكانك في اللقاء.');
        $this->assertSame(2, DB::table('rsvps')->where('state', 'confirmed')->count());
        $this->assertDatabaseHas('rsvps', ['id' => $past, 'state' => 'waiting']);
        $this->post("/events/$event/rsvp", ['action' => 'complete'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('alerts', 2);
    }

    public function test_only_publishing_the_profile_makes_the_new_number_eligible(): void
    {
        $user = $this->member();
        $key = $this->reserve($this->meetup($user), $user);
        DB::table('listings')->insert(['user_id' => $user->id, 'side' => 'need', 'kind' => 'Other', 'description' => 'Support']);
        $revision = $this->actingAs($user)->get('/profile?tab=basics')->viewData('revision');
        $this->post('/profile', ['tab' => 'basics', 'goto' => 'review', 'revision' => $revision, 'whatsapp' => '01012345678'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('rsvps', ['id' => $key, 'state' => 'waiting']);
        $revision = $this->get('/profile?tab=review')->viewData('revision');
        $this->post('/profile/publish', compact('revision'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('rsvps', ['id' => $key, 'state' => 'confirmed']);
    }

    public function test_only_owner_can_see_account_details_and_event_responses(): void
    {
        $owner = $this->member(null, ['super' => true]);
        $person = $this->member('+201012345678', ['birthday' => '1998-03-10', 'profile' => ['role' => 'Engineer',
            'contact' => 'work@example.test', 'time' => 'Monday', 'links' => [
                ['url' => 'https://public.example.org', 'label' => 'Blog', 'access' => 'members'],
                ['url' => 'https://private.example.org', 'label' => 'Hidden', 'access' => 'hidden'],
            ]]]);
        $this->reserve($this->meetup($owner), $person);
        $this->reserve($this->meetup($owner, ['title' => 'Private answer']), $person, 'maybe');
        $url = '/admin/members/'.$person->id;
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('tel:+201012345678')->assertSee('wa.me/201012345678')
            ->assertSee($person->email)->assertSee('work@example.test')->assertSee('Monday')->assertSee('Test Meetup')
            ->assertSee(memberDate($person->birthday))->assertSee('public.example.org')->assertDontSee('private.example.org')
            ->assertDontSee('Private answer')->assertDontSee($person->password)->assertDontSee($person->remember_token);
        $person->forceFill(['whatsapp' => null])->save();
        $this->get($url)->assertSee('الترقية متوقفة')->assertDontSee('tel:');
        $person->forceFill(['whatsapp' => '+201012345678'])->save();
        $this->actingAs($this->member(null, ['permissions' => ['review']]))->get($url)->assertOk()
            ->assertDontSee($person->email)->assertDontSee('work@example.test')->assertDontSee('201012345678')
            ->assertDontSee(memberDate($person->birthday))->assertDontSee('Test Meetup');
        $this->actingAs($this->member())->get($url)->assertForbidden();
    }

    public function test_cards_show_the_existing_counter_without_incrementing_it(): void
    {
        $member = $this->member();
        $this->meetup($member, ['public_preview' => true, 'view_count' => 1234]);
        $this->meetup($member, ['starts' => now()->subWeek(), 'ends' => now()->subDays(6), 'view_count' => 23]);
        $this->get('/')->assertSee('lucide-eye')->assertSee('<b>1,234</b> مشاهدة', false);
        $this->get('/events')->assertSee('<b>1,234</b> مشاهدة', false)->assertSee('<b>23</b> مشاهدة', false);
        $this->actingAs($member)->get('/home')->assertSee('<b>1,234</b> مشاهدة', false);
        $this->assertSame([1234, 23], DB::table('events')->orderBy('id')->pluck('view_count')->all());
    }
}
