<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_and_public_page_keep_details_separate_from_optional_agenda(): void
    {
        $admin = User::factory()->create(['super' => true, 'state' => 'active']);
        $fields = ['title' => 'Meetup', 'description' => 'تفاصيل مستقلة', 'place' => 'المنصورة',
            'starts' => now()->addDay()->toDateTimeString(), 'ends' => now()->addDays(2)->toDateTimeString()];
        $agenda = "٤:١٥ | المقدمة\r\nمثال <script>\r\n\r\n٥:٣٠ | النقاش\r\nسؤال وجواب";
        $this->actingAs($admin)->post('/admin/events/edit', $fields + ['agenda' => $agenda])->assertRedirect('/events/1');
        $this->get('/admin/events/edit/1')->assertOk()->assertSee('name="agenda"', false)->assertSee($agenda);
        $this->post('/admin/events/1/decide', ['action' => 'publish'])->assertRedirect();
        auth()->logout();
        $this->get('/events/1')->assertOk()->assertSeeTextInOrder(['وصف وتفاصيل اللقاء', 'تفاصيل مستقلة', 'أجندة اليوم', '٤:١٥', 'المقدمة', '٥:٣٠', 'النقاش'])
            ->assertSee('مثال <script>')->assertDontSee('مثال <script>', false);
        $this->actingAs($admin)->post('/admin/events/edit/1', $fields + ['agenda' => str_repeat('a', 5001)])->assertSessionHasErrors('agenda');
        $this->post('/admin/events/edit/1', $fields)->assertRedirect();
        $this->assertDatabaseHas('events', ['description' => $fields['description'], 'agenda' => $agenda]);
        $this->post('/admin/events/edit/1', $fields + ['agenda' => 'جلسة مفتوحة'])->assertRedirect();
        $this->get('/events/1')->assertSeeText('جلسة مفتوحة');
        $this->post('/admin/events/edit/1', $fields + ['agenda' => ''])->assertRedirect();
        $this->get('/events/1')->assertSee('تفاصيل مستقلة')->assertDontSee('أجندة اليوم');
    }

    public function test_migration_separates_both_legacy_formats_and_leaves_plain_text_alone(): void
    {
        $migration = require database_path('migrations/2026_12_24_190000_add_agenda_to_events.php');
        $migration->down();
        $author = User::factory()->create();
        $agenda = "١ ظهرًا – ٢ وربع | البداية\nملخص\n\n٢ وربع – ٣ ونص | الأسئلة\nنقاش";
        foreach (["الوصف\n\nأجندة اليوم\n\n".$agenda, "الوصف\n\n".$agenda, 'كلام عادي | تفاصيل'] as $text) {
            DB::table('events')->insert(['author' => $author->id, 'place' => 'DTC', 'title' => 'Example',
                'starts' => now(), 'ends' => now()->addHour(), 'description' => str_replace("\n", "\r\n", $text)]);
        }
        $migration->up();
        $this->assertSame(2, DB::table('events')->where(['description' => 'الوصف', 'agenda' => $agenda])->count());
        $this->assertDatabaseHas('events', ['description' => 'كلام عادي | تفاصيل', 'agenda' => null]);
    }
}
