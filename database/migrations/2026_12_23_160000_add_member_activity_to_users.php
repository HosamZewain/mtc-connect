<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('last_visit_at')->nullable();
            $table->unsignedBigInteger('profile_views')->default(0);
        });
        // Only surviving authenticated sessions are evidence of earlier activity.
        $sessions = DB::table('sessions')->whereNotNull('user_id')->groupBy('user_id')
            ->selectRaw('user_id, max(last_activity) as visited')->get();
        foreach ($sessions as $session) {
            DB::table('users')->where('id', $session->user_id)->update([
                'last_visit_at' => Carbon::createFromTimestamp($session->visited, config('app.timezone'))->toDateTimeString(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['last_visit_at', 'profile_views']));
    }
};
