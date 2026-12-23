<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const BROWSING_STATES = ['active', 'draft', 'pending', 'revise'];

    public function canBrowse(): bool
    {
        return in_array($this->state, self::BROWSING_STATES, true);
    }

    public const PASSWORD_MIN_LENGTH = 6;

    public const NEW_PASSWORD_RULE = 'required|string|min:'.self::PASSWORD_MIN_LENGTH.'|max:128|confirmed';

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['hide_connections', 'profile_views', 'last_visit_at', 'password', 'remember_token', 'birthday', 'whatsapp', 'email', 'profile', 'permissions', 'linkedin_id', 'share_slug', 'share_fields', 'share_indexed', 'share_featured'];

    protected function casts(): array
    {
        return ['last_visit_at' => 'datetime', 'profile_views' => 'integer', 'share_fields' => 'array', 'share_indexed' => 'boolean', 'share_featured' => 'boolean', 'email_verified_at' => 'datetime', 'password' => 'hashed', 'profile' => 'array', 'permissions' => 'array', 'birthday' => 'encrypted', 'whatsapp' => 'encrypted', 'joined_at' => 'datetime', 'hidden' => 'boolean', 'available' => 'boolean', 'super' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $user) {
            if (($user->isDirty('hidden') && $user->getAttribute('hidden')) || ($user->isDirty('state') && $user->state !== 'active')) {
                $user->share_fields = null;
                $user->share_indexed = false;
                $user->share_featured = false;
            }
        });
    }

    public function shareUrl(): ?string
    {
        return $this->state === 'active' && ! $this->getAttribute('hidden') && $this->share_slug && $this->share_fields ? url('/u/'.$this->share_slug) : null;
    }

    public function allowed(string $key): bool
    {
        return $this->state === 'active' && ($this->super || in_array($key, $this->permissions ?? [], true));
    }

    public function staff(): bool
    {
        return $this->state === 'active' && ($this->super || count($this->permissions ?? []));
    }

    public function p($key, $default = '')
    {
        return $this->profile[$key] ?? $default;
    }

    public function scopeVisible($q, User $viewer)
    {
        return $q->where('state', 'active')->where('hidden', false)
            ->whereNotIn('id', DB::table('blocks')->where('user_id', $viewer->id)->select('target'))
            ->whereNotIn('id', DB::table('blocks')->where('target', $viewer->id)->select('user_id'));
    }

    public function sees(User $target): bool
    {
        return $this->state === 'active' && ($this->is($target) || self::visible($this)->whereKey($target->id)->exists());
    }

    public function connection(User $other)
    {
        return DB::table('connections')->where('pair', pairKey($this->id, $other->id))->whereIn('state', ['accepted', 'pending'])->latest('id')->first();
    }

    public function allowsAudience(User $owner, ?string $level): bool
    {
        if ($this->is($owner)) {
            return true;
        }

        return $this->sees($owner) && ($level === 'members' || ($level === 'contacts' && $this->connection($owner)?->state === 'accepted'));
    }

    public function badges()
    {
        return DB::table('awards')->join('badges', 'badges.id', '=', 'awards.badge_id')->where('awards.user_id', $this->id)->get('badges.*');
    }
}
