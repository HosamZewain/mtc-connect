<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class CommunityStats
{
    public static function labels(string $body): array
    {
        $defaults = ['الأعضاء المسجلين', 'أعضاء المجتمع', 'الشركات', 'الفرص', 'المناسبات'];
        $saved = array_map('trim', explode('|', $body));
        // Older sites stored only the directory, opportunity and event labels.
        if (count($saved) === 3 && $body !== siteDefaults()['stats']['body']) {
            $saved = [$defaults[0], $saved[0], $defaults[2], $saved[1], $saved[2]];
        }

        return count($saved) === 5 ? array_replace($defaults, array_filter($saved, 'strlen')) : $defaults;
    }

    public static function totals(): array
    {
        $active = DB::table('users')->where('state', 'active')->select('id');
        $visible = (clone $active)->where('hidden', false);

        return [
            'registered' => DB::table('users')->count(),
            'published' => (clone $visible)->count(),
            'companies' => DB::table('companies')->whereNotNull('published')->where('state', '!=', 'archived')->whereIn('user_id', $active)->count(),
            'opportunities' => DB::table('opportunities')->where('state', 'published')->whereIn('user_id', $visible)->count(),
            'events' => DB::table('events')->where('state', 'published')->count(),
        ];
    }

    public static function snapshot(int $days): array
    {
        $at = now();
        $start = $at->copy()->startOfDay()->subDays($days - 1);
        $totals = self::totals();
        $states = DB::table('users')->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state');
        $saved = DB::table('users')->where('state', 'draft')->whereIn('id', DB::table('profile_drafts')->select('user_id'))->count();
        $breakdown = [
            'registered' => $states->get('draft', 0) - $saved,
            'saved' => $saved,
            'pending' => $states->get('pending', 0),
            'revise' => $states->get('revise', 0),
            'visible' => $totals['published'],
            'hidden' => $states->get('active', 0) - $totals['published'],
            'suspended' => $states->get('suspended', 0),
            'rejected' => $states->get('rejected', 0),
        ];
        $byDay = DB::table('users')->whereBetween('created_at', [$start, $at])
            ->selectRaw('date(created_at) as day, count(*) as n')->groupBy('day')->pluck('n', 'day');
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $series[$day] = $byDay->get($day, 0);
        }
        $recent = DB::table('users')->whereBetween('last_visit_at', [$start, $at])->count();
        $views = DB::table('users')->sum('profile_views');
        $push = DB::table('subscriptions')->distinct()->count('user_id');
        $connections = DB::table('connections')->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state');
        $listings = DB::table('listings')->where('active', true)->where('private', false)
            ->whereIn('user_id', DB::table('users')->where(['state' => 'active', 'hidden' => false])->select('id'))
            ->selectRaw('side, count(*) as n')->groupBy('side')->pluck('n', 'side');
        $interests = DB::table('interests')->count();
        $upcoming = DB::table('events')->where('state', 'published')->where('starts', '>', $at);
        $nextEvents = (clone $upcoming)->count();
        $responses = DB::table('rsvps')->whereIn('event_id', $upcoming->select('id'))
            ->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state');

        return compact('at', 'totals', 'breakdown', 'days', 'series', 'recent', 'views', 'push', 'connections', 'listings', 'interests', 'nextEvents', 'responses');
    }
}
