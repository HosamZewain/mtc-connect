<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ProfileEvents
{
    public static function registrations(User $person, bool $own = false): Collection
    {
        // Queue membership belongs to the registrant, including when previewing another audience.
        $now = now()->toDateTimeString();

        return DB::table('rsvps')->join('events', 'events.id', '=', 'rsvps.event_id')
            ->where('rsvps.user_id', $person->id)
            ->whereIn('rsvps.state', $own ? ['confirmed', 'waiting'] : ['confirmed'])
            ->where('events.state', 'published')
            ->orderByRaw('CASE WHEN events.ends > ? THEN events.starts END ASC NULLS LAST', [$now])
            ->orderByDesc('events.starts')->orderByDesc('events.id')
            ->get(['events.id', 'events.title', 'events.place', 'events.starts', 'events.ends', 'rsvps.state as registration'])
            ->each(function ($event) use ($now) {
                $event->phase = $event->ends <= $now ? 'past' : 'next';
            });
    }
}
