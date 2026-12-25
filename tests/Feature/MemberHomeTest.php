<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_pages_share_navigation_while_guest_and_preview_keep_the_public_header(): void
    {
        $this->get('/')->assertOk()->assertSee('hero-copy')->assertDontSee('hub-rail')->assertDontSee('member-home.css');
        $member = User::factory()->create(['state' => 'active', 'name' => 'Sample Member', 'hidden' => false]);
        $this->actingAs($member);
        foreach (['/', '/home'] as $path) {
            $this->get($path)->assertOk()->assertSee('id="hub-rail"', false)->assertSee('hub-mobile')
                ->assertSee('member-home.js')->assertSee('action="/people"', false)->assertSee('name="q"', false)
                ->assertSee('href="/people/'.$member->id.'"', false)->assertSee('class="alert-menu"', false)
                ->assertSee('href="/profile/work"', false)->assertSee('action="/logout"', false)
                ->assertSee('لسه مفيش مناسبات جاية')->assertDontSee('hub-featured')
                ->assertDontSee('hero-copy')->assertDontSee('لوحة الإدارة');
        }
        foreach (['/people', '/people/'.$member->id, '/events', '/companies', '/opportunities', '/connections', '/profile', '/settings', '/alerts'] as $path) {
            $response = $this->get($path)->assertOk()->assertSee('hub-rail')->assertSee('member-home.css')
                ->assertSee('hub-mobile')->assertSee('hub-toolbar')->assertDontSee('class="top"', false);
            $this->assertSame(1, substr_count($response->getContent(), 'class="alert-menu"'));
        }
        $this->actingAs(User::factory()->create(['state' => 'active', 'super' => true]));
        $this->get('/home')->assertSee('لوحة الإدارة');
        $this->get('/admin/preview')->assertOk()->assertSee('hero-copy')->assertDontSee('hub-rail');
    }

    public function test_featured_meetup_follows_published_schedule_and_private_rsvp(): void
    {
        $member = User::factory()->create(['state' => 'active']);
        foreach (['Later' => 5, 'Meetup #22: New product — First customer' => 1, 'Past event' => -2, 'Draft event' => 0] as $title => $offset) {
            $id = DB::table('events')->insertGetId([
                'title' => $title, 'place' => 'Delta', 'description' => 'Test', 'author' => $member->id,
                'starts' => now()->addDays($offset), 'ends' => now()->addDays($offset)->addHours(3),
                'state' => $offset === 0 ? 'draft' : 'published', 'capacity' => 50,
            ]);
            if ($offset === 1) {
                DB::table('rsvps')->insert(['event_id' => $id, 'user_id' => $member->id, 'state' => 'waiting']);
            }
        }
        $this->actingAs($member)->get('/')->assertOk()->assertSeeInOrder(['hub-featured', '#22', 'New product', 'First customer', 'في الانتظار', 'hub-meet', 'Later'])
            ->assertDontSee('Past event')->assertDontSee('Draft event');
        $this->actingAs(User::factory()->create(['state' => 'pending']))->get('/home')->assertOk()
            ->assertSee('hub-rail')->assertSee('تابع طلبك')->assertDontSee('في الانتظار')
            ->assertDontSee('href="/connections"', false)->assertDontSee('href="/profile/work"', false)
            ->assertDontSee('href="/opportunities/edit"', false)->assertDontSee('href="/people/'.$member->id.'"', false);
        $this->travel(3)->days();
        $this->get('/home')->assertSeeInOrder(['hub-featured', 'Later'])->assertDontSee('New product');
    }
}
