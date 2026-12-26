<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function event(array $fields = []): int
    {
        return DB::table('events')->insertGetId($fields + [
            'title' => 'لقاء المطورين', 'description' => 'وصف اللقاء', 'place' => 'جامعة المنصورة', 'state' => 'published',
            'starts' => '2027-01-15 18:00:00', 'ends' => '2027-01-15 21:00:00',
            'author' => User::factory()->create(['state' => 'active'])->id,
        ]);
    }

    private function properties(string $file): array
    {
        $lines = explode("\r\n", str_replace("\r\n ", '', rtrim($file, "\r\n")));

        return array_column(array_map(fn ($line) => explode(':', $line, 2), $lines), 1, 0);
    }

    public function test_guest_downloads_a_published_meetup_with_cairo_times_in_utc(): void
    {
        $this->travelTo('2026-12-26 12:00:00');
        $winter = $this->event(['map_url' => 'https://maps.app.goo.gl/Example?a=1,2']);
        $summer = $this->event(['starts' => '2027-07-15 18:00:00', 'ends' => '2027-07-16 00:30:00']);

        $this->get("/events/$winter")->assertOk()->assertSee('href="/events/'.$winter.'/calendar.ics"', false);
        $response = $this->get("/events/$winter/calendar.ics")->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="dtc-meetup-'.$winter.'.ics"');
        $event = $this->properties($response->getContent());
        $this->assertSame('20270115T160000Z', $event['DTSTART']);
        $this->assertSame('20270115T190000Z', $event['DTEND']);
        $this->assertSame('20261226T100000Z', $event['DTSTAMP']);
        $this->assertSame('لقاء المطورين', $event['SUMMARY']);
        $this->assertSame('جامعة المنصورة', $event['LOCATION']);
        $this->assertSame(url("/events/$winter"), $event['URL']);
        $this->assertSame('وصف اللقاء\n\nالخريطة: https://maps.app.goo.gl/Example?a=1\,2\n\nصفحة اللقاء: '.url("/events/$winter"), $event['DESCRIPTION']);

        $later = $this->properties($this->get("/events/$summer/calendar.ics")->getContent());
        $this->assertSame('20270715T150000Z', $later['DTSTART']);
        $this->assertSame('20270715T213000Z', $later['DTEND']);
        $this->assertStringNotContainsString('الخريطة', $later['DESCRIPTION']);
        $this->assertNotSame($event['UID'], $later['UID']);
        // Downloading is not a page view.
        $this->assertDatabaseHas('events', ['id' => $winter, 'view_count' => 1]);
        $this->assertDatabaseHas('events', ['id' => $summer, 'view_count' => 0]);
    }

    private function widget(string $page): array
    {
        $this->assertSame(1, preg_match('~<add-to-calendar-button(.*?)></add-to-calendar-button>~s', $page, $match));
        preg_match_all('~([a-zA-Z]+)="([^"]*)"~', $match[1], $attributes);

        return array_map('html_entity_decode', array_combine($attributes[1], $attributes[2]));
    }

    public function test_page_configures_the_locally_hosted_calendar_widget(): void
    {
        $this->travelTo('2026-12-26 12:00:00');
        $id = $this->event(['title' => 'لقاء R&D "AI"', 'description' => str_repeat('وصف ', 1000), 'ends' => '2027-01-16 00:30:00']);
        $page = $this->get("/events/$id")->assertOk()->assertSee('src="/assets/add-to-calendar/atcb.min.js', false)->getContent();
        $widget = $this->widget($page);
        $this->assertSame('لقاء R&D "AI"', $widget['name']);
        $this->assertSame('جامعة المنصورة', $widget['location']);
        $this->assertSame(['2027-01-15', '18:00', '2027-01-16', '00:30', 'Africa/Cairo'],
            [$widget['startDate'], $widget['startTime'], $widget['endDate'], $widget['endTime'], $widget['timeZone']]);
        $this->assertSame('أضف للتقويم', json_decode($widget['customLabels'], true)['label.addtocalendar']);
        $this->assertLessThan(400, mb_strlen($widget['description']));
        $this->assertStringEndsWith(url("/events/$id"), $widget['description']);
        // The widget rejects files that are not served over HTTPS.
        $this->assertArrayNotHasKey('icsFile', $widget);
        $secure = $this->widget($this->get("https://localhost/events/$id")->assertOk()->getContent());
        $this->assertSame("https://localhost/events/$id/calendar.ics", $secure['icsFile']);

        $folder = public_path('assets/add-to-calendar/');
        $this->assertFileExists($folder.'LICENSE.txt');
        $this->assertIsArray(json_decode(file_get_contents($folder.'locales/ar.json'), true, flags: JSON_THROW_ON_ERROR));
    }

    public function test_file_escapes_text_and_folds_long_arabic_lines(): void
    {
        $id = $this->event([
            'title' => 'Laravel, PHP; \\ Tips', 'place' => "قاعة 1\r\nBEGIN:VALARM",
            'description' => str_repeat('خبرات مختلفة على ترابيزة واحدة 🎉 ', 30)."\r\nسطر تاني",
        ]);
        $file = $this->get("/events/$id/calendar.ics")->assertOk()->getContent();

        $this->assertStringEndsWith("END:VCALENDAR\r\n", $file);
        foreach (explode("\r\n", $file) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
            $this->assertTrue(mb_check_encoding($line, 'UTF-8'));
            $this->assertStringNotContainsString("\n", $line);
            $this->assertNotSame('BEGIN:VALARM', $line);
        }
        $event = $this->properties($file);
        $this->assertSame('Laravel\, PHP\; \\\\ Tips', $event['SUMMARY']);
        $this->assertSame('قاعة 1\nBEGIN:VALARM', $event['LOCATION']);
        $this->assertStringContainsString(str_repeat('خبرات مختلفة على ترابيزة واحدة 🎉 ', 30).'\nسطر تاني', $event['DESCRIPTION']);
    }

    public function test_calendar_is_limited_to_published_meetups_and_accounts_that_can_browse(): void
    {
        $this->travelTo('2026-12-26 12:00:00');
        $published = $this->event();
        $hidden = [$this->event(['state' => 'draft']), $this->event(['state' => 'cancelled'])];
        $past = $this->event(['starts' => '2026-12-01 18:00:00', 'ends' => '2026-12-01 20:00:00']);

        $admin = User::factory()->create(['super' => true, 'state' => 'active']);
        foreach ([null, $admin] as $viewer) {
            if ($viewer) {
                $this->actingAs($viewer);
            }
            foreach ([...$hidden, 999] as $id) {
                $this->get("/events/$id/calendar.ics")->assertNotFound();
            }
        }
        $this->get("/events/$hidden[0]")->assertOk()->assertDontSee('calendar.ics')->assertDontSee('add-to-calendar');
        $this->get("/events/$past")->assertOk()->assertDontSee('calendar.ics')->assertDontSee('add-to-calendar');

        $this->actingAs(User::factory()->create(['state' => 'pending']))->get("/events/$published/calendar.ics")->assertOk();
        $this->actingAs(User::factory()->create(['state' => 'suspended']))->get("/events/$published/calendar.ics")->assertNotFound();
    }
}
