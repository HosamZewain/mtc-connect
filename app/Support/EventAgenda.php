<?php

namespace App\Support;

final class EventAgenda
{
    /** @return list<array{time: string, title: string, details: string}> */
    public static function entries(?string $agenda): array
    {
        $entries = [];
        foreach (preg_split('/\R/u', trim((string) $agenda)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$time, $title] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($time !== '' && $title !== '') {
                $entries[] = ['time' => $time, 'title' => $title, 'details' => ''];
            } elseif (! $entries || $entries[array_key_last($entries)]['title'] === '') {
                // Keep free-form agendas readable even without time separators.
                $entries[] = ['time' => '', 'title' => '', 'details' => $line];
            } else {
                $entries[array_key_last($entries)]['details'] .= $line."\n";
            }
        }

        return $entries;
    }
}
