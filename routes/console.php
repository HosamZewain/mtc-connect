<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('mtc:owner {email}', function () {
    $email = strtolower($this->argument('email'));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('super', true)->exists() || User::where('email', $email)->exists()) {
        return $this->error('Use an unused address. Only one owner is allowed.');
    }
    $pass = $this->secret('Initial password, '.User::PASSWORD_MIN_LENGTH.'+ characters');
    if (mb_strlen($pass) < User::PASSWORD_MIN_LENGTH) {
        return $this->error('Too short.');
    }
    $u = new User(['email' => $email, 'password' => $pass, 'name' => 'Community Admin']);
    $u->super = true;
    $u->hidden = true;
    $u->available = false;
    $u->state = 'active';
    $u->email_verified_at = now();
    $u->joined_at = now();
    $u->save();
    $this->info('Owner created.');
});
Artisan::command('mtc:expire', function () {
    DB::table('connections')->where('state', 'pending')->where('created_at', '<=', now()->subDays(14))->update(['state' => 'expired', 'updated_at' => now()]);
    foreach (DB::table('connections')->where('state', 'pending')->whereNull('reminded')->where('created_at', '<=', now()->subDays(7))->get() as $row) {
        if (DB::table('connections')->where('id', $row->id)->whereNull('reminded')->where('state', 'pending')->update(['reminded' => now()])) {
            inform($row->recipient, 'عندك طلب تواصل بانتظار الرد', '/connections');
        }
    }
});
Schedule::command('mtc:expire')->hourly()->withoutOverlapping();
