<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MemberProfile
{
    public static function network(User $viewer, User $person, bool $preview)
    {
        if ($person->hide_connections) {
            return null;
        }
        $pairs = DB::table('connections')->where('state', 'accepted')
            ->where(fn ($q) => $q->where('sender', $person->id)->orWhere('recipient', $person->id))
            ->selectRaw('CASE WHEN sender = ? THEN recipient ELSE sender END', [$person->id]);
        $query = User::visible($viewer)->where('hide_connections', false)->whereIn('id', $pairs);
        if (! $viewer->is($person)) {
            $query->whereIn('id', User::visible($person)->select('id'));
        }

        return $query->orderBy('name')->orderBy('id')->paginate(6, ['id', 'state', 'name', 'profile'], 'connections_page')
            ->appends($preview ? ['preview' => 1] : [])->fragment('connections');
    }

    public static function number($n): string
    {
        return strtr((string) $n, array_combine(range(0, 9), mb_str_split('٠١٢٣٤٥٦٧٨٩')));
    }

    public static function years($n): string
    {
        return match ((int) $n) {
            0 => 'أقل من سنة خبرة',
            1 => 'سنة خبرة',
            2 => 'سنتين خبرة',
            default => self::number($n).((int) $n <= 10 ? ' سنين خبرة' : ' سنة خبرة')
        };
    }

    public static function reason(string $description): string
    {
        $text = preg_replace('/[\w.-]+@[\w.-]+|(?:\d[\s()-]*){8,}/u', '', $description);

        return 'طلب خدمة · '.Str::limit(Str::squish($text), 95, '…');
    }

    public static function icon(array $link): string
    {
        $host = strtolower((string) parse_url($link['url'], PHP_URL_HOST));
        foreach (['linkedin.com' => 'linkedin', 'behance.net' => 'behance', 'facebook.com' => 'facebook', 'fb.com' => 'facebook', 'instagram.com' => 'instagram', 'github.com' => 'github'] as $domain => $name) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return $name;
            }
        }

        return 'globe';
    }

    public static function missing(User $person, $works): array
    {
        $missing = [];
        if (! $person->p('picture') && ! $person->p('li_picture')) {
            $missing['files'] = 'صورة شخصية';
        }
        $portfolio = collect($person->p('links', []))->contains(fn ($link) => $link['access'] !== 'hidden' &&
          (in_array(strtolower($link['label']), ['behance', 'github', 'website']) || self::icon($link) === 'behance'
          || Str::contains(mb_strtolower($link['label']), ['portfolio', 'أعمال'])));
        if (! $portfolio && ! $works->contains(fn ($item) => $item->access !== 'hidden')) {
            $missing['links'] = 'رابط أعمال';
        }

        return $missing;
    }
}
