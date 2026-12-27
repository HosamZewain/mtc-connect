<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('actual_attendance')->nullable();
            $table->json('gallery_photos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['actual_attendance', 'gallery_photos', 'view_count']));
    }
};
