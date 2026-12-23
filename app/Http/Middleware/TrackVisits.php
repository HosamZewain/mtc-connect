<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class TrackVisits
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->isMethod('GET') || ! $response->isOk() || $request->prefetch()
            || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            || ! ($viewer = $request->user())) {
            return $response;
        }

        $now = now();
        if (! $viewer->last_visit_at || $viewer->last_visit_at->lt($now->copy()->subMinute())) {
            DB::table('users')->where('id', $viewer->id)
                ->where(fn ($q) => $q->whereNull('last_visit_at')->orWhere('last_visit_at', '<=', $now->copy()->subMinute()))
                ->update(['last_visit_at' => $now]);
        }
        // Only count permitted full member pages. Assets, previews, and public link bots are excluded.
        $owner = $request->route('person');
        if ($request->is('people/*') && $owner instanceof User && ! $viewer->is($owner)) {
            $key = 'profile-view:'.hash_hmac('sha256', $viewer->id.':'.$owner->id, config('app.key'));
            if (Cache::add($key, 1, $now->copy()->addMinutes(30))) {
                DB::table('users')->where('id', $owner->id)->increment('profile_views');
            }
        }

        return $response;
    }
}
