<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PublicProfile;
use App\Support\ShareCard;
use App\Support\SharedItem;
use App\Support\ShareImage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Sharing extends Controller
{
    public function save(Request $r)
    {
        $r->validate(['enabled' => 'nullable|boolean', 'indexed' => 'nullable|boolean', 'featured' => 'nullable|boolean']);
        try {
            DB::transaction(function () use ($r) {
                $owner = User::where('state', 'active')->lockForUpdate()->findOrFail($r->user()->id);
                if (! $r->boolean('enabled')) {
                    $owner->share_fields = null;
                    $owner->share_indexed = false;
                    $owner->share_featured = false;
                } else {
                    ensureThat(! $owner->hidden, 'أظهر بروفايلك في دليل الأعضاء الأول.');
                    $allowed = array_keys(PublicProfile::LABELS + PublicProfile::links($owner));
                    $r->validate(['fields' => 'required|array|min:1|max:28', 'fields.*' => ['required', 'string', 'distinct', Rule::in($allowed)]], ['fields.required' => 'اختار معلومة واحدة على الأقل للمشاركة.', 'fields.*.in' => 'راجع البيانات والروابط المتاحة للمشاركة.']);
                    if (! $owner->share_slug) {
                        $r->validate(['slug' => ['nullable', 'string', 'min:3', 'max:48', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique('users', 'share_slug')]], ['slug.*' => 'اختار عنوان متاح من 3 إلى 48 حرف إنجليزي صغير أو رقم، وممكن تفصل بينهم بشرطة.']);
                        $owner->share_slug = $r->input('slug') ?: 'member-'.Str::lower(Str::random(14));
                    }
                    $owner->share_fields = array_values($r->input('fields'));
                    $owner->share_indexed = $r->boolean('indexed');
                    $owner->share_featured = $r->boolean('featured');
                    $data = PublicProfile::data($owner);
                    ensureThat(collect($data)->contains(fn ($item) => filled($item)), 'اختار جزء فيه بيانات منشورة بالفعل.');
                }
                $owner->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'العنوان مستخدم. اختار عنوان تاني.']);
        }

        $r->user()->refresh();

        return redirect('/settings#sharing')->with('ok', $r->boolean('enabled') ? 'اتحفظت إعدادات المشاركة العامة.' : 'اتقفلت المشاركة العامة.');
    }

    private function owner(string $slug): User
    {
        return User::where(['share_slug' => $slug, 'state' => 'active', 'hidden' => false])->whereNotNull('share_fields')->firstOrFail();
    }

    public function show(string $slug)
    {
        if (auth()->check() && auth()->user()->state !== 'active') {
            return redirect('/people');
        }
        $owner = $this->owner($slug);
        $profile = PublicProfile::data($owner);
        $shareUrl = url('/u/'.$slug);
        $title = implode(' · ', array_filter([$profile['name'] ?? 'عضو في مجتمع المنصورة للتكنولوجيا', $profile['role'] ?? null]));
        $summary = Str::limit(Str::squish($profile['bio'] ?? 'تعرّف على عضو في مجتمع المنصورة للتكنولوجيا والأعمال على MTC Connect.'), 170);
        $image = PublicProfile::cardUrl($owner);
        $indexed = $owner->share_indexed;

        return response()->view('people.public', compact('profile', 'shareUrl', 'title', 'summary', 'image', 'indexed'))
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', $indexed ? 'index, follow' : 'noindex, nofollow');
    }

    public function image(string $slug, string $slot, string $version)
    {
        abort_if(auth()->check() && auth()->user()->state !== 'active', 404);
        $owner = $this->owner($slug);
        $url = url("/u/$slug/$slot-$version.jpg");
        if ($slot === 'card') {
            abort_unless(PublicProfile::cardUrl($owner) === $url, 404);
            $jpeg = ShareCard::jpeg('member', PublicProfile::card($owner));
        } else {
            $path = PublicProfile::photo($owner, $slot);
            abort_unless($path && PublicProfile::imageUrl($owner, $slot, $path) === $url, 404);
            $jpeg = ShareImage::jpeg($path, $slot);
        }

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => $owner->share_indexed ? 'index' : 'noindex, noimageindex',
        ]);
    }

    // Private and missing records get the same page, so a guest can't tell which ones exist.
    public function item(string $type, int $id)
    {
        $memberUrl = url(SharedItem::PATHS[$type].$id);
        if (auth()->user()?->canBrowse()) {
            return redirect($memberUrl);
        }
        $card = SharedItem::card($type, $id);
        $page = SharedItem::page($type, $card);
        $shareUrl = SharedItem::url($type, $id);
        $image = $shareUrl.'/'.ShareCard::version($type, $card ?? SharedItem::GENERIC[$type]).'.jpg';

        return response()->view('shared', $page + compact('type', 'memberUrl', 'shareUrl', 'image') + ['indexed' => false])
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function itemImage(string $type, int $id, string $version)
    {
        $card = SharedItem::card($type, $id) ?? SharedItem::GENERIC[$type];
        abort_unless(ShareCard::version($type, $card) === $version, 404);

        return response(ShareCard::jpeg($type, $card), 200, [
            'Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, noimageindex',
        ]);
    }

    // Meetups follow the choice in their admin form. Companies and opportunities belong to the member who added them.
    public function saveItem(Request $r, string $type, int $id)
    {
        $r->validate(['public' => 'required|boolean']);
        $updated = DB::table($type === 'company' ? 'companies' : 'opportunities')->where(['id' => $id, 'user_id' => $r->user()->id])
            ->whereNotNull('published')->whereNotIn('state', ['archived', 'closed'])->update(['public_preview' => $r->boolean('public')]);
        abort_unless($updated, 404);

        return back()->with('ok', $r->boolean('public') ? 'التفاصيل بقت ظاهرة لأي حد معاه الرابط.' : 'الرابط بقى يعرض كارت عام من غير تفاصيل.');
    }

    public function sitemap()
    {
        $slugs = User::where(['state' => 'active', 'hidden' => false, 'share_indexed' => true])->whereNotNull('share_fields')->whereNotNull('share_slug')->pluck('share_slug');

        return response()->view('sitemap', compact('slugs'))->header('Content-Type', 'application/xml; charset=utf-8')->header('Cache-Control', 'no-store');
    }
}
