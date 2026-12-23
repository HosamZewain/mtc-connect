<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Company extends Model
{
    public const NETWORKS = ['LinkedIn', 'Facebook', 'Instagram', 'X', 'YouTube', 'TikTok', 'GitHub', 'Behance', 'Other'];

    public const STATES = ['pending' => 'قيد المراجعة', 'published' => 'منشورة', 'revise' => 'مطلوب تعديل', 'rejected' => 'مرفوضة', 'archived' => 'مخفية'];

    protected function casts(): array
    {
        return ['pending' => 'json:unicode', 'published' => 'json:unicode', 'published_at' => 'datetime', 'revision' => 'integer', 'public_preview' => 'boolean'];
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeListed($query, User $viewer)
    {
        return $query->whereNotNull('published')->where('state', '!=', 'archived')
            ->whereHas('submitter', fn ($user) => $user->where('state', 'active'))
            ->whereNotIn('user_id', DB::table('blocks')->where('user_id', $viewer->id)->select('target'))
            ->whereNotIn('user_id', DB::table('blocks')->where('target', $viewer->id)->select('user_id'));
    }

    public function statusLabel(): string
    {
        if ($this->published && $this->state === 'pending') {
            return 'تعديلات قيد المراجعة';
        }
        if ($this->published && $this->state === 'rejected') {
            return 'تم رفض التعديلات';
        }

        return self::STATES[$this->state];
    }

    public function mediaUrl(string $version, string $slot): string
    {
        return "/companies/{$this->id}/media/{$version}/{$slot}?v=".imageVersion($this->{$version}[$slot]);
    }

    public function mediaPaths(): array
    {
        return collect([$this->published, $this->pending])->flatMap(fn ($data) => [$data['logo'] ?? null, $data['cover'] ?? null])->filter()->unique()->values()->all();
    }
}
