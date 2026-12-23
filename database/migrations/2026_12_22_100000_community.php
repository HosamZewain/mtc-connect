<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('state')->default('draft')->index();
            $t->string('linkedin_id')->nullable()->unique();
            $t->string('birthday')->nullable(); // encrypted
            $t->string('whatsapp')->nullable();
            $t->json('profile')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamp('joined_at')->nullable();
            $t->boolean('hidden')->default(false);
            $t->boolean('available')->default(true);
            $t->boolean('super')->default(false);
            $t->json('permissions')->nullable();
        });
        $this->make('terms', function ($t) {
            $t->string('kind');
            $t->string('label', 100);
            $t->string('alias', 150)->nullable();
            $t->string('state')->default('pending');
            $t->unsignedBigInteger('author')->nullable();
            $t->unique(['kind', 'label']);
        });
        $this->make('listings', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('side');
            $t->string('kind');
            $t->string('description', 500);
            $t->string('payment')->nullable();
            $t->boolean('private')->default(false);
            $t->boolean('active')->default(true);
        });
        $this->make('connections', function ($t) {
            $t->foreignId('sender')->constrained('users')->cascadeOnDelete();
            $t->foreignId('recipient')->constrained('users')->cascadeOnDelete();
            $t->string('pair')->index();
            $t->string('reason');
            $t->text('message');
            $t->string('state')->index();
            $t->timestamp('reminded')->nullable();
        });
        $this->make('blocks', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('target')->constrained('users')->cascadeOnDelete();
            $t->unique(['user_id', 'target']);
        });
        $this->make('opportunities', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('state')->default('pending')->index();
            $t->json('published')->nullable();
            $t->json('pending')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->unsignedBigInteger('reviewer')->nullable();
            $t->unsignedBigInteger('closed_by')->nullable();
        });
        $this->make('interests', function ($t) {
            $t->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('message');
            $t->json('seen_version');
            $t->unique(['opportunity_id', 'user_id']);
        });
        $this->make('events', function ($t) {
            $t->string('title');
            $t->string('place');
            $t->text('description');
            $t->dateTime('starts');
            $t->dateTime('ends');
            $t->unsignedInteger('capacity')->nullable();
            $t->string('cover')->nullable();
            $t->string('state')->default('draft');
            $t->unsignedBigInteger('author');
        });
        $this->make('rsvps', function ($t) {
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('state');
            $t->unique(['event_id', 'user_id']);
        });
        $this->make('badges', function ($t) {
            $t->string('name')->unique();
            $t->string('color');
            $t->string('icon');
        });
        $this->make('awards', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'badge_id']);
        });
        $this->make('reports', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind');
            $t->unsignedBigInteger('target');
            $t->unsignedBigInteger('subject');
            $t->text('message');
            $t->string('state')->default('open');
            $t->unsignedBigInteger('assigned')->nullable();
            $t->text('decision')->nullable();
        });
        $this->make('settings', function ($t) {
            $t->string('name')->unique();
            $t->longText('value');
        });
        $this->make('audit', function ($t) {
            $t->unsignedBigInteger('actor')->nullable();
            $t->string('action');
            $t->string('subject');
            $t->text('detail')->nullable();
        });
        $this->make('announcements', function ($t) {
            $t->unsignedBigInteger('actor');
            $t->json('filters');
            $t->string('title');
            $t->text('body');
            $t->uuid('token')->unique();
        });
        $this->make('alerts', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('path');
            $t->timestamp('seen')->nullable();
            $t->unsignedBigInteger('announcement_id')->nullable();
            $t->unique(['user_id', 'announcement_id']);
        });
        $this->make('subscriptions', function ($t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('fingerprint', 64)->unique();
            $t->text('payload');
        });
        foreach (config('mtc.terms') as $kind => $choices) {
            foreach ($choices as $label => $alias) {
                DB::table('terms')->insert(compact('kind', 'label', 'alias') + ['state' => 'active']);
            }
        }
    }

    private function make($name, $callback)
    {
        Schema::create($name, function (Blueprint $t) use ($callback) {
            $t->id();
            $callback($t);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['subscriptions', 'alerts', 'announcements', 'audit', 'settings', 'reports', 'awards', 'badges', 'rsvps', 'events', 'interests', 'opportunities', 'blocks', 'connections', 'listings', 'terms'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn ($t) => $t->dropColumn(['state', 'linkedin_id', 'birthday', 'whatsapp', 'profile', 'review_note', 'joined_at', 'hidden', 'available', 'super', 'permissions']));
    }
};
