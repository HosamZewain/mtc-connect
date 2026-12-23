<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('share_slug', 48)->nullable()->unique();
            $table->json('share_fields')->nullable();
            $table->boolean('share_indexed')->default(false);
            $table->boolean('share_featured')->default(false);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('public_preview')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['share_slug']);
            $table->dropColumn(['share_slug', 'share_fields', 'share_indexed', 'share_featured']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('public_preview');
        });
    }
};
