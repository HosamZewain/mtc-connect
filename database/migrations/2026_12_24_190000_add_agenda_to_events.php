<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->text('agenda')->nullable());

        // Earlier meetups used an optional heading followed by "time | topic" lines.
        DB::table('events')->select('id', 'description')->chunkById(100, function ($events) {
            foreach ($events as $event) {
                $text = str_replace("\r\n", "\n", $event->description);
                $slot = '/^\h*\p{Nd}[^|\n]{0,39}\|\h*\S/mu';
                if (preg_match_all($slot, $text, $matches, PREG_OFFSET_CAPTURE) < 2) {
                    continue;
                }
                $start = $matches[0][0][1];
                $intro = substr($text, 0, $start);
                if (! preg_match('/\n\h*\n(?:أجندة اليوم\h*\n+)?\z/u', $intro) || ! trim($intro)) {
                    continue;
                }
                DB::table('events')->where('id', $event->id)->update([
                    'description' => trim(preg_replace('/^أجندة اليوم\s*\z/mu', '', $intro)),
                    'agenda' => substr($text, $start),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('events')->whereNotNull('agenda')->select('id', 'description', 'agenda')->chunkById(100, function ($events) {
            foreach ($events as $event) {
                DB::table('events')->where('id', $event->id)->update([
                    'description' => $event->description."\n\nأجندة اليوم\n\n".$event->agenda,
                ]);
            }
        });
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('agenda'));
    }
};
