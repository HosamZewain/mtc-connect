<?php

namespace App\Http\Middleware;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Member
{
    public function handle($request, $next, $level = 'active')
    {
        $u = $request->user();
        if (! $u) {
            return redirect()->guest(route('login'));
        }
        if ($u->state === 'suspended' && $level !== 'account') {
            return redirect('/status');
        }
        if ($level === 'browse' && ! $u->canBrowse()) {
            return redirect('/status');
        }
        if (in_array($level, ['active', 'staff']) && $u->state !== 'active') {
            if ($u->canBrowse() && $request->is('people/*')) {
                return redirect('/people');
            }

            return redirect('/status');
        }
        if ($level === 'staff') {
            abort_unless($u->staff(), 403);
        }
        $response = $next($request);
        // Only explicitly cacheable image streams (including their 304s) opt out.
        if (! ($response instanceof StreamedResponse && $response->getEtag() && $response->headers->hasCacheControlDirective('must-revalidate'))) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }
}
