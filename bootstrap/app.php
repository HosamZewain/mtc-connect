<?php

use App\Http\Middleware\BrowserPolicy;
use App\Http\Middleware\Member;
use App\Http\Middleware\TrackVisits;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(SubstituteBindings::class, Member::class);
        $middleware->web(append: [BrowserPolicy::class, TrackVisits::class]);
        $middleware->redirectUsersTo('/status');
        $middleware->trustHosts(at: fn () => ['^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST), '/').'$'], subdomains: false);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A QueryException message includes values from the submitted form.
        $exceptions->report(function (PDOException $error) {
            if (! app()->isProduction()) {
                return;
            }
            $site = collect($error->getTrace())->first(fn ($frame) => str_starts_with($frame['file'] ?? '', app_path().DIRECTORY_SEPARATOR));
            $driverCode = $error->errorInfo[1] ?? null;
            logger()->error(in_array($driverCode, [5, 6], true) ? 'SQLite database is locked' : 'Database operation failed', [
                'sql_state' => $error->errorInfo[0] ?? $error->getCode(),
                'driver_code' => $driverCode,
                'location' => $site ? basename($site['file']).':'.($site['line'] ?? 0) : null,
                'route' => request()->route()?->uri(),
            ]);

            return false;
        });
        $exceptions->dontFlash(['code', 'current_password', 'password', 'password_confirmation']);
    })->create();
