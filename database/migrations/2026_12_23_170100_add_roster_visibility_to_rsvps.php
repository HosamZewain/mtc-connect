<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Previous maybe/declined replies were submitted under a private notice.
        Schema::table('rsvps', fn (Blueprint $table) => $table->boolean('share_reply')->default(false));
    }

    public function down(): void
    {
        Schema::table('rsvps', fn (Blueprint $table) => $table->dropColumn('share_reply'));
    }
};
