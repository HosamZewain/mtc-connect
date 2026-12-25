<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class PublicProfile
{
    public const SECTIONS = [
        'registrations' => 'المناسبات المؤكدة', 'works' => 'نماذج الأعمال المتاحة للأعضاء',
        'companies' => 'الشركات المنشورة', 'opportunities' => 'ملخصات الفرص المنشورة',
    ];

    public const LABELS = [
        'name' => 'الاسم', 'picture' => 'الصورة الشخصية', 'role' => 'المسمى الوظيفي', 'bio' => 'نبذة عني',
        'city' => 'المدينة', 'years' => 'سنوات الخبرة', 'joined' => 'تاريخ الانضمام', 'time' => 'وقت التعاون',
        'field' => 'المجالات', 'specialty' => 'التخصصات', 'skill' => 'المهارات', 'industry' => 'القطاعات',
        'offer' => 'أقدر أقدم إيه؟', 'need' => 'بدور على إيه؟', 'badges' => 'الشارات', 'cover' => 'صورة الغلاف',
    ];

    // Only a public publishing decision adds sections. Reading a link or saving a
    // draft must not broaden the audience of an existing profile.
    public static function withSections(array $fields): array
    {
        return array_values(array_unique([...$fields, ...array_keys(self::SECTIONS)]));
    }

    public const PROFESSIONAL_FIELDS = [
        'name', 'role', 'bio', 'picture', 'cover', 'years', 'skill', 'specialty', 'field', 'industry',
        'joined', 'badges',
    ];

    public static function setAudience(User $owner, array $fields): void
    {
        if (! $fields || $owner->hidden) {
            $owner->share_fields = null;
            $owner->share_indexed = false;
            $owner->share_featured = false;

            return;
        }

        if (! $owner->shareUrl()) {
            $owner->share_slug ??= 'member-'.Str::lower(Str::random(14));
            $owner->share_indexed = false;
            $owner->share_featured = false;
        }
        $owner->share_fields = array_values($fields);
    }

    public static function links(User $owner): array
    {
        return self::eligibleLinks($owner->p('links', []));
    }

    public static function eligibleLinks(array $items): array
    {
        $links = [];
        foreach ($items as $link) {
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

    public static function workImage(User $owner, string $version): ?string
    {
        if (! in_array('works', $owner->share_fields ?? [], true)) {
            return null;
        }

        return DB::table('portfolio_items')->where(['user_id' => $owner->id, 'access' => 'members'])
            ->pluck('image')->first(fn ($path) => str_starts_with($path, 'people/'.$owner->id.'/work/')
                && self::imageUrl($owner, 'work', $path) === url("/u/{$owner->share_slug}/work-$version.jpg")
                && Storage::disk('local')->exists($path));
    }

    private static function companies(User $owner)
    {
        return Company::where('user_id', $owner->id)->whereNotNull('published')->where('state', '!=', 'archived');
    }

    private static function logoPath(User $owner, ?string $path): ?string
    {
        return $path && dirname($path) === "people/{$owner->id}/companies" && Storage::disk('local')->exists($path)
            ? $path : null;
    }

    public static function companyLogo(User $owner, string $version): ?string
    {
        if (! in_array('companies', $owner->share_fields ?? [], true)) {
            return null;
        }

        $expected = url("/u/{$owner->share_slug}/logo-$version.jpg");
        $path = self::companies($owner)->toBase()->get(['published->logo as logo'])->pluck('logo')
            ->first(fn ($path) => is_string($path) && self::imageUrl($owner, 'logo', $path) === $expected);

        return self::logoPath($owner, $path);
    }

    public static function imageUrl(User $owner, string $slot, string $path): string
    {
        $version = substr(hash('sha256', ($slot === 'card' ? 'dtc1/' : 'v1/').$path), 0, 20);

        return url('/u/'.$owner->share_slug.'/'.$slot.'-'.$version.'.jpg');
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
                if ($key === 'picture') {
                    $fields['card'] = self::imageUrl($owner, 'card', $path);
                }
            }
        }
        $fields['links'] = array_intersect_key(self::links($owner), $allowed);
        foreach (array_intersect(['field', 'specialty', 'skill', 'industry'], array_keys($allowed)) as $kind) {
            $fields[$kind] = DB::table('terms')->where(['kind' => $kind, 'state' => 'active'])->whereIn('id', $owner->p($kind, []))->pluck('label')->all();
        }
        if (isset($allowed['badges'])) {
            $fields['badges'] = $owner->badges()->map(fn ($badge) => (object) [
                'name' => $badge->name, 'icon' => $badge->icon, 'color' => $badge->color,
            ])->all();
        }
        foreach (['offer', 'need'] as $side) {
            if (isset($allowed[$side])) {
                $fields[$side] = DB::table('listings')->where(['user_id' => $owner->id, 'side' => $side, 'private' => false, 'active' => true])->get(['kind', 'payment', 'description']);
            }
        }

        if (isset($allowed['registrations'])) {
            $fields['registrations'] = ProfileEvents::registrations($owner);
        }
        if (isset($allowed['works'])) {
            $fields['works'] = DB::table('portfolio_items')->where(['user_id' => $owner->id, 'access' => 'members'])
                ->latest('id')->get(['title', 'url', 'image'])
                ->filter(fn ($work) => str_starts_with($work->image, 'people/'.$owner->id.'/work/'))
                ->map(fn ($work) => (object) [
                    'title' => $work->title, 'url' => $work->url,
                    'imageUrl' => self::imageUrl($owner, 'work', $work->image),
                ]);
        }
        if (isset($allowed['opportunities'])) {
            $fields['opportunities'] = DB::table('opportunities')
                ->where(['user_id' => $owner->id, 'state' => 'published'])->whereNotNull('published')
                ->latest('published_at')->latest('id')
                ->get(['published->title as title', 'published->kind as kind', 'published->payment as payment', 'published_at'])
                ->map(fn ($row) => (array) $row);
        }
        if (isset($allowed['companies'])) {
            $fields['companies'] = self::companies($owner)
                ->latest('published_at')->latest('id')->get(['published'])
                ->map(function ($company) use ($owner) {
                    $info = array_intersect_key($company->published, array_flip(['name', 'city', 'specialties']));
                    if ($path = self::logoPath($owner, $company->published['logo'] ?? null)) {
                        $info['logoUrl'] = self::imageUrl($owner, 'logo', $path);
                    }

                    return $info;
                });
        }

        return $fields;
    }
}
