<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Companies;
use App\Http\Controllers\Directory;
use App\Http\Controllers\EventAttendance;
use App\Http\Controllers\Events;
use App\Http\Controllers\Opportunities;
use App\Http\Controllers\Portfolio;
use App\Http\Controllers\Profile;
use App\Http\Controllers\Sharing;
use App\Http\Controllers\Social;
use App\Http\Middleware\Member;
use Illuminate\Support\Facades\Route;

Route::get('/', [Account::class, 'landing']);
Route::get('/sitemap.xml', [Sharing::class, 'sitemap']);
Route::get('/u/{slug}', [Sharing::class, 'show'])->where('slug', '[a-z0-9-]{3,48}')->name('shared.profile');
Route::get('/meetups/{id}/cover', [Events::class, 'publicCover'])->whereNumber('id');
Route::get('/u/{slug}/{slot}-{version}.jpg', [Sharing::class, 'image'])->where(['slug' => '[a-z0-9-]{3,48}', 'slot' => 'card|picture|cover', 'version' => '[a-f0-9]{20}']);
Route::get('/share/{type}/{id}', [Sharing::class, 'item'])->whereIn('type', ['event', 'company', 'opportunity'])->where('id', '[0-9]{1,18}')->name('shared.item');
Route::get('/share/{type}/{id}/{version}.jpg', [Sharing::class, 'itemImage'])->whereIn('type', ['event', 'company', 'opportunity'])->where(['id' => '[0-9]{1,18}', 'version' => '[a-f0-9]{20}']);
Route::get('/gallery/{name}', [Account::class, 'photo'])->where('name', '[a-zA-Z0-9._-]+');
Route::middleware('guest')->group(function () {
    foreach (['login', 'register', 'forgot'] as $name) {
        Route::get('/'.$name, [Account::class, 'form'])->name($name);
    }
    Route::get('/reset/{token}', [Account::class, 'form'])->name('password.reset');
    Route::middleware('throttle:10,1')->group(function () {
        foreach (['forgot', 'reset'] as $name) {
            Route::post('/'.$name, [Account::class, 'reset']);
        }
        foreach (['login', 'register'] as $name) {
            Route::post('/'.$name, [Account::class, $name]);
        }
        Route::get('/linkedin', [Account::class, 'linkedin']);
        Route::get('/linkedin/callback', [Account::class, 'linkedin']);
    });
});
Route::middleware(Member::class.':account')->group(function () {
    Route::post('/logout', [Account::class, 'logout']);
    Route::get('/status', [Account::class, 'status']);
    Route::get('/verify/{id?}/{hash?}', [Account::class, 'status']);
    Route::match(['get', 'post'], '/settings', [Account::class, 'settings'])->middleware('throttle:60,1');
});
Route::middleware(Member::class.':applicant')->group(function () {
    Route::post('/status/profile', [Profile::class, 'updatePending'])->middleware('throttle:20,1,pending-update');
    Route::get('/profile', [Profile::class, 'edit']);
    Route::get('/profile/files/{slot}', [Profile::class, 'file']);
    Route::post('/profile', [Profile::class, 'save'])->middleware('throttle:60,1');
    Route::post('/profile/publish', [Profile::class, 'publish'])->middleware('throttle:12,1');
    Route::get('/files/{person}/{slot}', [Directory::class, 'file']);
    Route::get('/alerts', [Social::class, 'alerts']);
    Route::post('/alerts/{id}/open', [Social::class, 'openAlert'])->whereNumber('id');
    Route::post('/alerts/read', [Social::class, 'read']);
    Route::post('/push/test', [Social::class, 'testPush'])->middleware('throttle:4,1,push-test');
    Route::post('/push/status', [Social::class, 'pushStatus'])->middleware('throttle:30,1,push-status');
    Route::match(['post', 'delete'], '/push', [Social::class, 'push'])->middleware('throttle:10,1,push-device');
});
Route::middleware(Member::class.':browse')->group(function () {
    Route::get('/home', [Directory::class, 'home']);
    Route::get('/people', [Directory::class, 'search']);
    Route::get('/companies', [Companies::class, 'index']);
    Route::get('/companies/{company}', [Companies::class, 'show'])->whereNumber('company');
    Route::get('/companies/{company}/media/{version}/{slot}', [Companies::class, 'media'])->whereNumber('company')->whereIn('version', ['pending', 'published'])->whereIn('slot', ['logo', 'cover']);
    Route::get('/opportunities', [Opportunities::class, 'index']);
    Route::get('/opportunities/{id}', [Opportunities::class, 'show'])->whereNumber('id');
    Route::get('/events', [Events::class, 'index']);
    Route::get('/events/{id}', [Events::class, 'show'])->whereNumber('id');
    Route::get('/events/{id}/cover', [Events::class, 'cover']);
    Route::post('/events/{id}/rsvp', [Events::class, 'rsvp'])->middleware('throttle:30,1');
});
Route::middleware(Member::class)->group(function () {
    Route::post('/suggest', [Directory::class, 'suggest'])->middleware('throttle:8,10');
    Route::post('/settings/sharing', [Sharing::class, 'save'])->middleware('throttle:30,1');
    Route::post('/share/{type}/{id}', [Sharing::class, 'saveItem'])->whereIn('type', ['company', 'opportunity'])->where('id', '[0-9]{1,18}')->middleware('throttle:30,1');
    Route::get('/profile/work/{id?}', [Portfolio::class, 'index'])->whereNumber('id');
    Route::post('/profile/work/{id?}', [Portfolio::class, 'save'])->whereNumber('id')->middleware('throttle:30,10,portfolio');
    Route::get('/people/{person}/work/{id}', [Portfolio::class, 'image'])->whereNumber('id');
    Route::get('/people/{person}', [Directory::class, 'show']);
    Route::get('/connections', [Social::class, 'inbox']);
    Route::post('/connect/{person}', [Social::class, 'connect'])->middleware('throttle:20,1');
    Route::post('/connections/{id}', [Social::class, 'respond']);
    Route::post('/block/{person}', [Social::class, 'block']);
    Route::post('/report', [Social::class, 'report'])->middleware('throttle:12,10');
    Route::get('/companies/edit/{id?}', [Companies::class, 'edit'])->whereNumber('id');
    Route::post('/companies/edit/{id?}', [Companies::class, 'save'])->whereNumber('id')->middleware('throttle:15,10,company-save');
    Route::post('/companies/{id}/decide', [Companies::class, 'decide'])->whereNumber('id');
    Route::get('/opportunities/edit/{id?}', [Opportunities::class, 'edit']);
    Route::post('/opportunities/edit/{id?}', [Opportunities::class, 'save'])->middleware('throttle:12,10');
    Route::post('/opportunities/{id}/interest', [Opportunities::class, 'interest'])->middleware('throttle:20,10');
    Route::post('/opportunities/{id}/decide', [Opportunities::class, 'decide']);
});
Route::prefix('admin')->middleware(Member::class.':staff')->group(function () {
    Route::get('/members/{person}', [Admin::class, 'member']);
    Route::post('/members/mode', [Admin::class, 'membershipMode']);
    Route::post('/members/bulk', [Admin::class, 'bulkReview']);
    Route::post('/members/{person}', [Admin::class, 'review']);
    Route::post('/award/{person}', [Admin::class, 'award']);
    Route::post('/reports/{id}', [Admin::class, 'report']);
    foreach (['term', 'badge', 'content', 'gallery', 'access', 'news'] as $name) {
        Route::post('/'.$name, [Admin::class, $name]);
    }
    Route::get('/preview/{photo?}', [Admin::class, 'preview']);
    Route::get('/events/{id}/attendance', [EventAttendance::class, 'index'])->whereNumber('id');
    Route::post('/events/{id}/attendance/download', [EventAttendance::class, 'download'])->whereNumber('id')->middleware('throttle:10,1,attendance-export');
    Route::get('/events/edit/{id?}', [Events::class, 'edit']);
    Route::post('/events/edit/{id?}', [Events::class, 'save']);
    Route::post('/events/{id}/decide', [Events::class, 'decide']);
    Route::get('/{page?}', [Admin::class, 'index']);
});
