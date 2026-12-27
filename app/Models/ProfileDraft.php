<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProfileDraft extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id'];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }

    public static function canRepublish(User $user): bool
    {
        return $user->state === 'active' && $user->joined_at !== null;
    }

    public static function snapshot(User $user): array
    {
        $items = DB::table('listings')->where('user_id', $user->id)->orderBy('id')->get()->map(fn ($row) => [
            'side' => $row->side, 'kind' => $row->kind, 'description' => $row->description, 'payment' => $row->payment,
            'private' => (bool) $row->private, 'paused' => ! $row->active,
        ])->all();

        return ['name' => $user->name, 'whatsapp' => $user->whatsapp, 'profile' => $user->profile ?? [], 'items' => $items, 'saved' => [], 'tab' => 'basics'];
    }

    // Compare what will actually be published, ignoring the wizard position,
    // empty form rows and defaults introduced by visiting an optional step.
    private static function sections(array $data): array
    {
        $p = $data['profile'];
        $experience = [$p['years'] ?? null, $p['time'] ?? null];
        foreach (array_keys(config('mtc.categories')) as $key) {
            $experience[$key] = array_map('intval', $p[$key] ?? []);
            sort($experience[$key]);
        }

        return [
            'بياناتي' => [$data['name'], $data['whatsapp'], $p['role'] ?? null, $p['bio'] ?? null, $p['city'] ?? null, $p['contact'] ?? null],
            'الخبرة' => $experience,
            'التعاون' => collect($data['items'])->filter(fn ($i) => filled($i['description']))
                ->map(fn ($i) => [$i['side'], $i['kind'] ?: 'أخرى', $i['description'], $i['payment'], $i['private'], $i['paused']])->values()->all(),
            'الصور' => [$p['picture'] ?? null, $p['li_picture'] ?? null, $p['cover'] ?? null],
            'الـCV' => [$p['cv'] ?? null, $p['cv_access'] ?? 'hidden'],
            'الروابط' => collect($p['links'] ?? [])->filter(fn ($link) => filled($link['url']))
                ->map(fn ($link) => [$link['label'] ?: 'Website', $link['url'], $link['access']])->values()->all(),
        ];
    }

    public static function pendingSections(User $owner, ?array $data = null): array
    {
        if (! self::canRepublish($owner)) {
            return [];
        }
        $data ??= self::find($owner->id)?->payload;
        if (! $data) {
            return [];
        }
        $published = self::sections(self::snapshot($owner));

        return array_keys(array_filter(self::sections($data), fn ($fields, $key) => $fields !== $published[$key], ARRAY_FILTER_USE_BOTH));
    }
}
