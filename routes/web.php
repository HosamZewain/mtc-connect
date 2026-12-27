<?php

use App\Http\Controllers\{
    AccountController,
    AdminController,
    CompaniesController,
    DirectoryController,
    EventAttendanceController,
    EventsController,
    OpportunitiesController,
    PortfolioController,
    ProfileController,
    SharingController,
    SocialController
};
use App\Http\Middleware\Member;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::controller(AccountController::class)->group(function () {
    Route::get('/', 'landing');
    Route::get('/session/resume', 'resume');

    Route::get('/gallery/{name}', 'photo')
        ->where('name', '[a-zA-Z0-9._-]+');
});

Route::controller(SharingController::class)->group(function () {
    Route::get('/sitemap.xml', 'sitemap');

    Route::prefix('u/{slug}')
        ->where(['slug' => '[a-z0-9-]{3,48}'])
        ->group(function () {
            Route::get('/', 'show')
                ->name('shared.profile');

            Route::get('/{slot}-{version}.jpg', 'image')
                ->where([
                    'slot' => 'card|picture|cover|work|logo',
                    'version' => '[a-f0-9]{20}',
                ]);
        });
});

// Public Events
Route::prefix('events')
    ->controller(EventsController::class)
    ->group(function () {
        Route::get('/', 'index')->name('events.index');

        Route::get('/{id}', 'show')
            ->whereNumber('id')
            ->name('events.show');

        Route::get('/{id}/cover', 'cover')
            ->whereNumber('id');
    });

Route::get('/meetups/{id}/cover', [EventsController::class, 'publicCover'])
    ->whereNumber('id');

/*
|--------------------------------------------------------------------------
| Guest Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')
    ->controller(AccountController::class)
    ->group(function () {
        Route::get('/login', 'form')->name('login');
        Route::get('/register', 'form')->name('register');
        Route::get('/forgot', 'form')->name('forgot');
        Route::get('/reset/{token}', 'form')->name('password.reset');

        Route::middleware('throttle:10,1')->group(function () {
            Route::post('/login', 'login');
            Route::post('/register', 'register');

            Route::post('/forgot', 'reset');
            Route::post('/reset', 'reset');

            Route::prefix('linkedin')->group(function () {
                Route::get('/', 'linkedin');
                Route::get('/callback', 'linkedin');
            });
        });
    });

/*
|--------------------------------------------------------------------------
| Account Routes
|--------------------------------------------------------------------------
*/
Route::middleware(Member::class . ':account')
    ->controller(AccountController::class)
    ->group(function () {
        Route::post('/logout', 'logout');

        Route::get('/status', 'status');
        Route::get('/verify/{id?}/{hash?}', 'status');

        Route::match(['get', 'post'], '/settings', 'settings')
            ->middleware('throttle:60,1');
    });

/*
|--------------------------------------------------------------------------
| Applicant Routes
|--------------------------------------------------------------------------
*/
Route::middleware(Member::class . ':applicant')->group(function () {

    // Profile
    Route::controller(ProfileController::class)->group(function () {
        Route::post('/status/profile', 'updatePending')
            ->middleware('throttle:20,1,pending-update');

        Route::prefix('profile')->group(function () {
            Route::get('/', 'edit');
            Route::get('/files/{slot}', 'file');

            Route::post('/', 'save')
                ->middleware('throttle:60,1');

            Route::post('/publish', 'publish')
                ->middleware('throttle:12,1');
        });
    });

    // Directory Files
    Route::get('/files/{person}/{slot}', [DirectoryController::class, 'file']);

    // Alerts and Push Notifications
    Route::controller(SocialController::class)->group(function () {
        Route::prefix('alerts')->group(function () {
            Route::get('/', 'alerts');
            Route::post('/read', 'read');

            Route::post('/{id}/open', 'openAlert')
                ->whereNumber('id');
        });

        Route::prefix('push')->group(function () {
            Route::post('/test', 'testPush')
                ->middleware('throttle:4,1,push-test');

            Route::post('/status', 'pushStatus')
                ->middleware('throttle:30,1,push-status');

            Route::match(['post', 'delete'], '/', 'push')
                ->middleware('throttle:10,1,push-device');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Browse Routes
|--------------------------------------------------------------------------
*/

Route::middleware(Member::class . ':browse')->group(function () {

    // Directory
    Route::controller(DirectoryController::class)->group(function () {
        Route::get('/home', 'home');
        Route::get('/people', 'search');
    });

    // Companies
    Route::prefix('companies')
        ->controller(CompaniesController::class)
        ->group(function () {
            Route::get('/', 'index');

            Route::get('/{company}', 'show')
                ->whereNumber('company');

            Route::get('/{company}/media/{version}/{slot}', 'media')
                ->whereNumber('company')
                ->whereIn('version', ['pending', 'published'])
                ->whereIn('slot', ['logo', 'cover']);
        });

    // Opportunities
    Route::prefix('opportunities')
        ->controller(OpportunitiesController::class)
        ->group(function () {
            Route::get('/', 'index');

            Route::get('/{id}', 'show')
                ->whereNumber('id');
        });

    // Event RSVP
    Route::post('/events/{id}/rsvp', [EventsController::class, 'rsvp'])
        ->middleware('throttle:30,1');
});

/*
|--------------------------------------------------------------------------
| Member Routes
|--------------------------------------------------------------------------
*/
Route::middleware(Member::class)->group(function () {

    // Directory
    Route::controller(DirectoryController::class)->group(function () {
        Route::post('/suggest', 'suggest')
            ->middleware('throttle:8,10');

        Route::get('/people/{person}', 'show');
    });

    // Profile Sharing
    Route::post('/settings/sharing', [SharingController::class, 'save'])
        ->middleware('throttle:30,1');

    // Portfolio
    Route::controller(PortfolioController::class)->group(function () {
        Route::prefix('profile/work')->group(function () {
            Route::get('/{id?}', 'index')
                ->whereNumber('id');

            Route::post('/{id?}', 'save')
                ->whereNumber('id')
                ->middleware('throttle:30,10,portfolio');
        });

        Route::get('/people/{person}/work/{id}', 'image')
            ->whereNumber('id');
    });

    // Social and Connections
    Route::controller(SocialController::class)->group(function () {
        Route::prefix('connections')->group(function () {
            Route::get('/', 'inbox');
            Route::post('/{id}', 'respond');
        });

        Route::post('/connect/{person}', 'connect')
            ->middleware('throttle:20,1');

        Route::post('/block/{person}', 'block');

        Route::post('/report', 'report')
            ->middleware('throttle:12,10');
    });

    // Companies Management
    Route::prefix('companies')
        ->controller(CompaniesController::class)
        ->group(function () {
            Route::get('/edit/{id?}', 'edit')
                ->whereNumber('id');

            Route::post('/edit/{id?}', 'save')
                ->whereNumber('id')
                ->middleware('throttle:15,10,company-save');

            Route::post('/{id}/decide', 'decide')
                ->whereNumber('id');
        });

    // Opportunities Management
    Route::prefix('opportunities')
        ->controller(OpportunitiesController::class)
        ->group(function () {
            Route::get('/edit/{id?}', 'edit');

            Route::post('/edit/{id?}', 'save')
                ->middleware('throttle:12,10');

            Route::post('/{id}/interest', 'interest')
                ->middleware('throttle:20,10');

            Route::post('/{id}/decide', 'decide');
        });
});

/*
|--------------------------------------------------------------------------
| Administration Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->middleware(Member::class . ':staff')
    ->group(function () {

        // Administration
        Route::controller(AdminController::class)->group(function () {

            // Members Management
            Route::prefix('members')->group(function () {
                Route::post('/mode', 'membershipMode');
                Route::post('/bulk', 'bulkReview');

                Route::get('/{person}', 'member');
                Route::post('/{person}', 'review');
            });

            // Awards and Reports
            Route::post('/award/{person}', 'award');
            Route::post('/reports/{id}', 'report');

            // Content and Configuration
            Route::post('/term', 'term');
            Route::post('/badge', 'badge');
            Route::post('/content', 'content');
            Route::post('/gallery', 'gallery');
            Route::post('/access', 'access');
            Route::post('/news', 'news');

            Route::get('/preview/{photo?}', 'preview');
        });

        // Events Management
        Route::prefix('events')->group(function () {
            Route::controller(EventAttendanceController::class)->group(function () {
                Route::get('/{id}/attendance', 'index')
                    ->whereNumber('id');

                Route::post('/{id}/attendance/download', 'download')
                    ->whereNumber('id')
                    ->middleware('throttle:10,1,attendance-export');
            });

            Route::controller(EventsController::class)->group(function () {
                Route::get('/edit/{id?}', 'edit');
                Route::post('/edit/{id?}', 'save');
                Route::post('/{id}/decide', 'decide');
            });
        });

        // Administration Pages (Keep Last)
        Route::get('/{page?}', [AdminController::class, 'index']);
    });