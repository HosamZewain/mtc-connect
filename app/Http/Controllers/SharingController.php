<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\{
    PublicProfile,
    ShareImage
};
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\{
    Facades\DB,
    Str
};
use Illuminate\Validation\{
    Rule,
    ValidationException
};

final class SharingController extends Controller
{
    public function save(Request $r)
    {
        $r->validate(['enabled' => 'nullable|boolean', 'indexed' => 'nullable|boolean', 'featured' => 'nullable|boolean']);
        try {
            DB::transaction(function () use ($r) {
                $owner = User::where('state', 'active')->lockForUpdate()->findOrFail($r->user()->id);
                if ($r->boolean('from_profile')) {
                    ensureThat($r->boolean('enabled') && ! $owner->shareUrl(), 'إعدادات المشاركة اتغيّرت. راجع الرابط الحالي.');
                }
                if (! $r->boolean('enabled')) {
                    $owner->share_fields = null;
                    $owner->share_indexed = false;
                    $owner->share_featured = false;
                } else {
                    ensureThat(! $owner->hidden, 'أظهر بروفايلك في دليل الأعضاء الأول.');
                    $allowed = array_keys(PublicProfile::LABELS + PublicProfile::links($owner));
                    $r->validate(['fields' => 'required|array|min:1|max:' . count($allowed), 'fields.*' => ['required', 'string', 'distinct', Rule::in($allowed)]], ['fields.required' => 'اختار معلومة واحدة على الأقل للمشاركة.', 'fields.*.in' => 'راجع البيانات والروابط المتاحة للمشاركة.']);
                    if (! $owner->share_slug) {
                        $r->validate(['slug' => ['nullable', 'string', 'min:3', 'max:48', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique('users', 'share_slug')]], ['slug.*' => 'اختار عنوان متاح من 3 إلى 48 حرف إنجليزي صغير أو رقم، وممكن تفصل بينهم بشرطة.']);
                        $owner->share_slug = $r->input('slug') ?: 'member-' . Str::lower(Str::random(14));
                    }
                    $owner->share_fields = PublicProfile::withSections($r->input('fields'));
                    $owner->share_indexed = $r->boolean('indexed');
                    $owner->share_featured = $r->boolean('featured');
                    $data = PublicProfile::data($owner);
                    ensureThat(collect($data)->contains(fn($item) => filled($item)), 'اختار جزء فيه بيانات منشورة بالفعل.');
                }
                $owner->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'العنوان مستخدم. اختار عنوان تاني.']);
        }

        $r->user()->refresh();

        if ($r->boolean('from_profile')) {
            return redirect('/people/' . $r->user()->id . '#profile-share')->with('ok', 'تم تفعيل رابط البروفايل العام.');
        }

        return redirect('/settings#sharing')->with('ok', $r->boolean('enabled') ? 'اتحفظت إعدادات المشاركة العامة.' : 'اتقفلت المشاركة العامة.');
    }

    private function owner(string $slug): User
    {
        $owner = User::where('share_slug', $slug)->firstOrFail();
        abort_unless($owner->shareUrl(), 404);

        return $owner;
    }

    public function show(string $slug)
    {
        if (auth()->check() && auth()->user()->state !== 'active') {
            return redirect('/people');
        }
        $owner = $this->owner($slug);
        $profile = PublicProfile::data($owner);
        $shareUrl = url('/u/' . $slug);
        $title = implode(' · ', array_filter([$profile['name'] ?? 'عضو في مجتمع الدلتا للتكنولوجيا', $profile['role'] ?? null]));
        $summary = Str::limit(Str::squish($profile['bio'] ?? 'تعرّف على عضو في مجتمع الدلتا للتكنولوجيا والأعمال على DTC Connect.'), 170);
        $image = $profile['card'] ?? url('/assets/share-community.jpg?v=dtc1');
        $indexed = $owner->share_indexed;

        return response()->view('people.public', compact('profile', 'shareUrl', 'title', 'summary', 'image', 'indexed'))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', $indexed ? 'index, follow' : 'noindex, nofollow');
    }

    public function image(string $slug, string $slot, string $version)
    {
        abort_if(auth()->check() && auth()->user()->state !== 'active', 404);
        $owner = $this->owner($slug);
        $path = match ($slot) {
            'work' => PublicProfile::workImage($owner, $version),
            'logo' => PublicProfile::companyLogo($owner, $version),
            default => PublicProfile::photo($owner, $slot === 'cover' ? 'cover' : 'picture'),
        };
        abort_unless($path && PublicProfile::imageUrl($owner, $slot, $path) === url("/u/$slug/$slot-$version.jpg"), 404);

        return response(ShareImage::jpeg($path, $slot === 'work' ? 'cover' : $slot), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => $owner->share_indexed ? 'index' : 'noindex, noimageindex',
        ]);
    }

    public function sitemap()
    {
        $slugs = User::where(['state' => 'active', 'hidden' => false, 'share_indexed' => true])->whereNotNull('share_fields')->whereNotNull('share_slug')->pluck('share_slug');

        $eventIds = DB::table('events')->where('state', 'published')->orderBy('id')->pluck('id');

        return response()->view('sitemap', compact('slugs', 'eventIds'))->header('Content-Type', 'application/xml; charset=utf-8')->header('Cache-Control', 'no-store');
    }
}
