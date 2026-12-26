<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class EventCalendar
{
    public static function file(object $event): string
    {
        $link = url('/events/'.$event->id);
        $details = [$event->description];
        if ($event->map_url) {
            $details[] = 'الخريطة: '.$event->map_url;
        }
        $details[] = 'صفحة اللقاء: '.$link;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Delta Tech Community//DTC Connect//AR',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            // A stable ID lets calendars update the entry when the file is added again.
            'UID:event-'.$event->id.'@'.parse_url($link, PHP_URL_HOST),
            'DTSTAMP:'.self::utc(now()),
            'DTSTART:'.self::utc($event->starts),
            'DTEND:'.self::utc($event->ends),
            'SUMMARY:'.self::text($event->title),
            'LOCATION:'.self::text($event->place),
            'DESCRIPTION:'.self::text(implode("\n\n", $details)),
            'URL:'.$link,
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode('', array_map(self::fold(...), $lines));
    }

    // Stored times are in Cairo. UTC avoids shipping its daylight saving rules in the file.
    private static function utc($date): string
    {
        return Carbon::parse($date)->utc()->format('Ymd\THis\Z');
    }

    private static function text(string $value): string
    {
        $value = preg_replace('/[^\P{Cc}\n\t]/u', '', preg_replace('/\R/u', "\n", trim($value)));

        return strtr($value, ['\\' => '\\\\', ';' => '\;', ',' => '\,', "\n" => '\n']);
    }

    // Lines hold up to 75 bytes. Continuations start with a space and never split a character.
    private static function fold(string $line): string
    {
        $folded = '';
        while (strlen($line) > 75) {
            $part = mb_strcut($line, 0, 75, 'UTF-8');
            $folded .= $part."\r\n";
            $line = ' '.substr($line, strlen($part));
        }

        return $folded.$line."\r\n";
    }
}
