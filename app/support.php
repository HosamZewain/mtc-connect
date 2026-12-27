<?php

use App\Jobs\DeliverPush;
use App\Support\AvatarPreview;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

function mtcIcon(string $name): HtmlString
{
    $file = resource_path('icons/'.basename($name).'.svg');

    return new HtmlString(is_file($file) ? file_get_contents($file) : '');
}
function pairKey(int $a, int $b): string
{
    return min($a, $b).'-'.max($a, $b);
}
function setting(string $key, mixed $default = null): mixed
{
    $item = DB::table('settings')->where('name', $key)->value('value');

    return $item === null ? $default : json_decode($item, true);
}
function setSetting(string $key, mixed $value): void
{
    DB::table('settings')->updateOrInsert(['name' => $key], ['value' => json_encode($value, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
}
function recordAction(string $action, string $subject, string $detail = ''): void
{
    DB::table('audit')->insert(compact('action', 'subject', 'detail') + ['actor' => auth()->id(), 'created_at' => now()]);
}
function inform(int $user, string $title, string $path = '/alerts', ?string $body = null, ?int $campaign = null): void
{
    $id = DB::table('alerts')->insertGetId(compact('title', 'path', 'body') + ['user_id' => $user, 'created_at' => now(), 'announcement_id' => $campaign]);
    if (config('mtc.vapid.publicKey') && DB::table('subscriptions')->where('user_id', $user)->exists()) {
        DeliverPush::dispatch($id)->afterCommit();
    }
}
function stateLabel($state)
{
    return config("mtc.states.$state", $state);
}
function ensureThat($test, string $text)
{
    if (! $test) {
        throw ValidationException::withMessages(['form' => $text]);
    }
}
function listingTerms()
{
    return DB::table('terms')->where('state', 'active')->orderBy('label')->get()->groupBy('kind');
}
function asPage($list, int $size = 12)
{
    return new LengthAwarePaginator($list->forPage($page = max(1, request()->integer('page', 1)), $size)->values(), $list->count(), $size, $page, ['path' => request()->url(), 'query' => request()->except('page')]);
}
function checkedAccess(string $right)
{
    abort_unless(auth()->user()?->allowed($right), 403);
}
function memberDate($date): string
{
    return strtr(Carbon::parse($date)->locale('ar')->translatedFormat('j F Y'), array_combine(range(0, 9), mb_str_split('٠١٢٣٤٥٦٧٨٩')));
}
function startsOn($date)
{
    return Carbon::parse($date)->locale('ar')->translatedFormat('j F Y · g:i A');
}
function audienceName($key)
{
    return config('mtc.audience')[$key] ?? 'مخفي';
}
function payName($key)
{
    return config('mtc.payments')[$key] ?? '';
}
function savePrivate($file, string $dir)
{
    return $file->store($dir, 'local') ?: throw new RuntimeException('تعذر حفظ الملف');
}
function privateFile(?string $path, bool $download = false)
{
    abort_unless($path && Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, $download ? 'cv.pdf' : basename($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], $download ? 'attachment' : 'inline');
}
// Uploads get a new storage key on every replacement. Keep the browser key
// stable through unrelated profile edits, but separate authenticated sessions.
function imageVersion(string $path): string
{
    return substr(hash_hmac('sha256', $path, request()->session()->getId()), 0, 32);
}

function privateImage(?string $path, bool $avatar = false, bool $gallery = false)
{
    abort_unless($path && Storage::disk('local')->exists($path), 404);
    $version = $gallery ? hash('sha256', $path) : imageVersion($path);
    $versioned = $gallery || request()->query('v') === $version;
    $file = $avatar ? AvatarPreview::for($path) : $path;
    $response = privateFile($file);
    if (! str_starts_with((string) $response->headers->get('Content-Type'), 'image/')) {
        return $response;
    }
    $response->headers->set('Cache-Control', $versioned
        ? 'private, max-age=1800, must-revalidate'
        : 'private, no-cache, must-revalidate');
    $response->setEtag($version.($file === $path ? '-original' : '-avatar384'));
    $response->isNotModified(request());

    return $response;
}

function siteDefaults()
{
    return [
        'intro' => ['title' => 'مكانك وسط ناس بتكمّل خبرتك', 'body' => 'اتعرّف على مجتمع الدلتا للتكنولوجيا والأعمال. شارك خبرتك، واكتشف فرص شغل وشراكات، وقابل ناس عندها نفس اهتماماتك.', 'order' => 1, 'visible' => true],
        'stats' => ['title' => 'المجتمع بالأرقام', 'body' => 'عضو في المجتمع|فرصة مفتوحة|لقاء ومناسبة', 'order' => 2, 'visible' => true],
        'features' => ['title' => 'إيه اللي هتلاقيه هنا؟', 'body' => 'من أول تعارف لحد أول مشروع، اختار بنفسك مين تتعاون معاه.', 'order' => 3, 'visible' => true],
        'gallery' => ['title' => 'من لقاءاتنا في الدلتا', 'body' => 'خبرات مختلفة على ترابيزة واحدة.', 'order' => 4, 'visible' => true],
        'join' => ['title' => 'جاهز تنضم للمجتمع؟', 'body' => 'الانضمام متاح من أي مكان لكل المهتمين بالتكنولوجيا والبيزنس من سن ١٨ سنة. الإدارة بتراجع كل طلب قبل القبول.', 'order' => 5, 'visible' => true],
        'cta' => 'انضم للمجتمع', 'photos' => [], 'cards' => [
            ['دليل الأعضاء', 'دور بالمهارات والتخصص والمدينة، واتعرف على خبرات الناس والخدمات اللي بيقدموها.'],
            ['فرص حقيقية', 'اعرض وظيفة أو فكرة شراكة، وابعث رسالة لصاحب الفرصة اللي تهمك.'],
            ['لقاءات المجتمع', 'اكتشف اللقاءات الجاية، وشوف مين هيحضر وسجّل حضورك بضغطة.'],
            ['تواصل بخصوصية', 'اشرح سبب تواصلك. بيانات التواصل بتظهر للطرفين بعد القبول.']]];
}

function internationalPhone(?string $raw, ?string $region = null, bool $mobileOnly = false): ?string
{
    $digits = strtr((string) $raw, array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'), [...range(0, 9), ...range(0, 9)]));
    $digits = preg_replace('/[\s()\-\x{200E}\x{200F}\x{061C}]+/u', '', $digits);
    if (str_starts_with($digits, '00')) {
        $digits = '+'.substr($digits, 2);
    }
    if (! preg_match('/^\+?\d{6,15}$/D', $digits)) {
        return null;
    }
    if (! str_starts_with($digits, '+')) {
        $region ??= 'EG';
    }
    $util = PhoneNumberUtil::getInstance();
    try {
        $number = $util->parse($digits, $region);
        if (! $util->isValidNumber($number)) {
            return null;
        }
        if ($region && ! $util->isValidNumberForRegion($number, $region)) {
            return null;
        }
        if ($mobileOnly && ! in_array($util->getNumberType($number), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true)) {
            return null;
        }

        return $util->format($number, PhoneNumberFormat::E164);
    } catch (NumberParseException) {
        return null;
    }
}
