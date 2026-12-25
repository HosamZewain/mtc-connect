<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PastEventTest extends TestCase
{
    use RefreshDatabase;

    private function fields(): array
    {
        return ['title' => 'First Meetup', 'description' => 'Discussion', 'place' => 'Mansoura',
            'starts' => now()->subWeek()->toDateTimeString(), 'ends' => now()->subWeek()->addHours(2)->toDateTimeString()];
    }

    public function test_archived_meetup_uses_actual_attendance_and_only_public_photos(): void
    {
        $admin = User::factory()->create(['super' => true, 'state' => 'active']);
        $site = siteDefaults();
        $site['photos'] = ['gallery/one.jpg', 'gallery/two.jpg'];
        setSetting('site', $site);
        $this->actingAs($admin)->get('/admin/events/edit')->assertSee('توثيق لقاء سابق');
        $this->post('/admin/events/edit', $this->fields() + ['gallery_photos' => ['gallery/private.jpg']])->assertSessionHasErrors('gallery_photos.0');
        $this->post('/admin/events/edit', $this->fields() + ['actual_attendance' => 145, 'gallery_photos' => $site['photos']])->assertRedirect('/events/1');
        $this->get('/admin/events/edit/1')->assertSee('145');
        $this->get('/events/1')->assertSee('نشر كلقاء سابق')->assertDontSee('event-views');
        $this->assertDatabaseHas('events', ['view_count' => 0]);
        $this->post('/admin/events/1/decide', ['action' => 'publish'])->assertSessionHasNoErrors();
        $this->get('/events/1')->assertOk()->assertSee('الحضور الفعلي · 145')->assertDontSee('reply-tabs')->assertDontSee('/rsvp');
        $this->post('/events/1/rsvp', ['action' => 'join'])->assertSessionHasErrors('form');
        $this->assertDatabaseCount('rsvps', 0);
        auth()->logout();
        $this->get('/events')->assertSeeTextInOrder(['اللقاءات السابقة', 'First Meetup', 'الحضور الفعلي · 145'])->assertDontSee('أكّدوا الحضور · 0');
        $this->get('/events/1')->assertSee('التسجيل مغلق')->assertSee('/gallery/two.jpg')->assertDontSee('/login?event=1" class="btn"');
        $this->get('/')->assertDontSee('First Meetup');
        $site['gallery']['visible'] = false;
        setSetting('site', $site);
        $this->get('/events/1')->assertDontSee('/gallery/one.jpg')->assertDontSee('/gallery/two.jpg');
    }

    public function test_published_event_views_are_public_and_exclude_non_page_requests(): void
    {
        $member = User::factory()->create(['state' => 'active']);
        DB::table('events')->insert($this->fields() + ['author' => $member->id, 'state' => 'published']);
        $this->get('/events/1')->assertSee('event-views')->assertSee('<b>1</b> مشاهدة', false);
        $this->get('/events/1?reply=confirmed');
        $this->head('/events/1');
        $this->get('/events/1', ['Purpose' => 'prefetch']);
        $this->get('/events/1', ['User-Agent' => 'facebookexternalhit/1.1']);
        $this->get('/events/1', ['X-Requested-With' => 'XMLHttpRequest']);
        $this->get('/events');
        $this->assertDatabaseHas('events', ['view_count' => 1]);
        $this->actingAs($member)->get('/events/1')->assertSee('<b>2</b> مشاهدة', false);
        $this->assertDatabaseHas('events', ['view_count' => 2]);
    }
}
