<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// The part of a meetup, company or opportunity that guests see through a shared link.
// Descriptions, contact details, attendance and the member who added it never go in here.
final class SharedItem
{
    public const PATHS = ['event' => '/events/', 'company' => '/companies/', 'opportunity' => '/opportunities/'];

    public const GENERIC = [
        'event' => ['title' => 'مناسبة في مجتمع المنصورة للتكنولوجيا'],
        'company' => [],
        'opportunity' => ['kind' => 'فرصة', 'title' => 'فرصة في مجتمع المنصورة للتكنولوجيا'],
    ];

    private const PAYMENTS = ['paid' => 'مدفوع', 'free' => 'من غير مقابل', 'equity' => 'شراكة بنسبة'];

    public static function url(string $type, int $id): string
    {
        return url("/share/$type/$id");
    }

    // Null means guests may only see the generic card.
    public static function card(string $type, int $id): ?array
    {
        return match ($type) {
            'event' => self::event($id),
            'company' => self::company($id),
            'opportunity' => self::opportunity($id),
        };
    }

    public static function page(string $type, ?array $card): array
    {
        $title = $card['title'] ?? $card['name'] ?? self::GENERIC[$type]['title'] ?? 'شركة في مجتمع المنصورة للتكنولوجيا';
        $facts = array_filter([
            'briefcase-business' => implode(' · ', array_filter([$card['kind'] ?? null, $card['payment'] ?? null])),
            'layers' => $card['about'] ?? null, 'calendar-days' => $card['date'] ?? null, 'map-pin' => $card['place'] ?? null,
        ]);
        $summary = $facts ? implode(' · ', $facts) : 'سجّل دخولك على MTC Connect عشان تشوف التفاصيل.';

        return compact('title', 'facts', 'summary');
    }

    private static function event(int $id): ?array
    {
        $event = DB::table('events')->where(['id' => $id, 'state' => 'published', 'public_preview' => true])->where('ends', '>', now())->first();
        if (! $event) {
            return null;
        }
        $date = memberDate($event->starts);
        [$day, $month, $year] = explode(' ', $date);

        return compact('day', 'month', 'year') + [
            'title' => $event->title, 'date' => Carbon::parse($event->starts)->locale('ar')->translatedFormat('l').' '.$date,
            'place' => $event->place, 'photo' => $event->cover,
        ];
    }

    private static function company(int $id): ?array
    {
        $company = Company::whereKey($id)->where('public_preview', true)->whereNotNull('published')->where('state', '!=', 'archived')
            ->whereHas('submitter', fn ($user) => $user->where('state', 'active'))->first()?->published;

        return $company ? [
            'name' => $company['name'], 'about' => implode('، ', array_slice($company['specialties'] ?? [], 0, 4)),
            'place' => $company['city'] ?? null, 'photo' => $company['logo'] ?? null,
        ] : null;
    }

    private static function opportunity(int $id): ?array
    {
        $published = DB::table('opportunities')->where(['id' => $id, 'state' => 'published', 'public_preview' => true])
            ->whereIn('user_id', User::where(['state' => 'active', 'hidden' => false])->select('id'))->value('published');
        $data = $published ? json_decode($published, true) : null;

        return $data ? [
            'title' => $data['title'], 'kind' => $data['kind'] === 'أخرى' ? 'فرصة' : $data['kind'],
            'payment' => self::PAYMENTS[$data['payment']] ?? null, 'place' => $data['place'] ?? null,
        ] : null;
    }
}
