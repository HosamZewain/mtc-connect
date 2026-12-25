<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_links_work_on_cards_and_details_and_can_be_removed(): void
    {
        $admin = User::factory()->create(['super' => true, 'state' => 'active']);
        $fields = ['title' => 'Meetup', 'description' => 'وصف اللقاء', 'place' => 'جامعة المنصورة',
            'starts' => now()->addDay()->toDateTimeString(), 'ends' => now()->addDays(2)->toDateTimeString()];
        $url = 'https://maps.app.goo.gl/Example?g_st=abc&test=1';
        $this->actingAs($admin)->get('/admin/events/edit')->assertOk()->assertSee('name="map_url"', false);
        $this->post('/admin/events/edit', $fields + ['map_url' => $url])->assertRedirect('/events/1');
        $this->get('/admin/events/edit/1')->assertSee('value="'.e($url).'"', false);
        $this->post('/admin/events/1/decide', ['action' => 'publish'])->assertRedirect();
        $this->get('/home')->assertSee($url);
        auth()->logout();
        foreach (['/events', '/events/1'] as $page) {
            $this->get($page)->assertOk()->assertSee('href="'.e($url).'" target="_blank" rel="noopener noreferrer"', false)
                ->assertSee('<bdi>جامعة المنصورة</bdi>', false);
        }
        $this->actingAs($admin);
        foreach (['javascript:alert(1)', 'not a link', 'https://example.org/'.str_repeat('a', 4096)] as $invalid) {
            $this->post('/admin/events/edit/1', $fields + ['map_url' => $invalid])->assertSessionHasErrors('map_url');
        }
        $this->post('/admin/events/edit/1', $fields)->assertRedirect();
        $this->assertDatabaseHas('events', ['id' => 1, 'map_url' => $url]);
        $this->post('/admin/events/edit/1', $fields + ['map_url' => 'https://maps.apple.com/?q=Mansoura'])->assertRedirect();
        $this->get('/events/1')->assertSee('https://maps.apple.com/?q=Mansoura');
        $this->post('/admin/events/edit/1', $fields + ['map_url' => ''])->assertRedirect();
        $this->assertDatabaseHas('events', ['id' => 1, 'map_url' => null]);
        $this->get('/events/1')->assertSeeText($fields['place'])->assertDontSee('class="line event-map"', false);
    }
}
