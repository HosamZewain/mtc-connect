<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PublicProfile
{
    public const LABELS = [
        'name' => 'الاسم', 'picture' => 'الصورة الشخصية', 'role' => 'المسمى الوظيفي', 'bio' => 'نبذة عني',
        'city' => 'المدينة', 'years' => 'سنوات الخبرة', 'joined' => 'تاريخ الانضمام', 'time' => 'وقت التعاون',
        'field' => 'المجالات', 'specialty' => 'التخصصات', 'skill' => 'المهارات', 'industry' => 'القطاعات',
        'offer' => 'أقدر أقدم إيه؟', 'need' => 'بدور على إيه؟', 'badges' => 'الشارات', 'cover' => 'صورة الغلاف',
    ];

    public static function links(User $owner): array
    {
        $links = [];
        foreach ($owner->p('links', []) as $link) {
            if (($link['access'] ?? '') === 'members' && preg_match('~^https?://~i', $link['url'] ?? '')) {
                $links['link_'.hash('sha256', $link['url'])] = ['url' => $link['url'], 'label' => ($link['label'] ?? null) ?: parse_url($link['url'], PHP_URL_HOST)];
            }
        }

        return $links;
    }

    public static function photo(User $owner, string $key): ?string
    {
        $path = $owner->p($key);
        if (! in_array($key, $owner->share_fields ?? [], true) || ! $path || ! str_starts_with($path, 'people/'.$owner->id.'/') || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return $path;
    }

    public static function imageUrl(User $owner, string $slot, string $path): string
    {
        $version = substr(hash('sha256', 'v1/'.$path), 0, 20);

        return url('/u/'.$owner->share_slug.'/'.$slot.'-'.$version.'.jpg');
    }

    // Only the selected fields that are drawn on the preview image.
    public static function card(User $owner): array
    {
        $allowed = $owner->share_fields ?? [];

        return [
            'name' => in_array('name', $allowed, true) ? $owner->name : null,
            'role' => in_array('role', $allowed, true) ? $owner->p('role') : null,
            'photo' => self::photo($owner, 'picture'),
        ];
    }

    public static function cardUrl(User $owner): string
    {
        return url('/u/'.$owner->share_slug.'/card-'.ShareCard::version('member', self::card($owner)).'.jpg');
    }

    // Build the public representation explicitly. Never serialize a User or a profile draft.
    public static function data(User $owner): array
    {
        $allowed = array_flip($owner->share_fields);
        $fields = [];
        foreach (['role', 'city', 'years', 'bio', 'time'] as $key) {
            if (isset($allowed[$key]) && filled($owner->p($key))) {
                $fields[$key] = (string) $owner->p($key);
            }
        }
        if (isset($allowed['name'])) {
            $fields['name'] = $owner->name;
        }
        if (isset($allowed['joined']) && $owner->joined_at) {
            $fields['joined'] = memberDate($owner->joined_at);
        }
        foreach (['picture', 'cover'] as $key) {
            if ($path = self::photo($owner, $key)) {
                $fields[$key] = self::imageUrl($owner, $key, $path);
            }
        }
        $fields['links'] = array_intersect_key(self::links($owner), $allowed);
        foreach (array_intersect(['field', 'specialty', 'skill', 'industry'], array_keys($allowed)) as $kind) {
            $fields[$kind] = DB::table('terms')->where(['kind' => $kind, 'state' => 'active'])->whereIn('id', $owner->p($kind, []))->pluck('label')->all();
        }
        if (isset($allowed['badges'])) {
            $fields['badges'] = $owner->badges()->pluck('name')->all();
        }
        foreach (['offer', 'need'] as $side) {
            if (isset($allowed[$side])) {
                $fields[$side] = DB::table('listings')->where(['user_id' => $owner->id, 'side' => $side, 'private' => false, 'active' => true])->get(['kind', 'payment', 'description']);
            }
        }

        return $fields;
    }
}
