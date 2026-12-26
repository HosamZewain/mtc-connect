<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\EventCalendar;
use App\Support\MemberBasics;
use App\Support\MemberSearch;
use App\Support\ShareImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class Events extends Controller
{
    public static function withAttendance(array $columns = ['events.*'])
    {
        return DB::table('events')->select($columns)->selectSub(
            DB::table('rsvps')->selectRaw('count(*)')->whereColumn('event_id', 'events.id')->where('state', 'confirmed'),
            'confirmed_count'
        );
    }

    private static function publishedPhotos(): array
    {
        $site = setting('site', siteDefaults());

        return ! empty($site['gallery']['visible']) ? $site['photos'] : [];
    }

    // Respect removals and visibility changes in the main gallery.
    private static function attachPhotos(iterable $events): void
    {
        $published = null;
        foreach ($events as $event) {
            $event->photos = [];
            if ($event->gallery_photos && now()->gte($event->ends)) {
                $published ??= self::publishedPhotos();
                $event->photos = array_values(array_intersect(json_decode($event->gallery_photos, true), $published));
            }
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if ($user && ! $user->canBrowse()) {
            return redirect('/status');
        }

        $now = now();
        $events = self::withAttendance()->where('state', 'published')
            ->orderByRaw('case when ends > ? then 0 else 1 end', [$now])
            ->orderByRaw('case when ends > ? then starts end asc', [$now])
            ->orderByDesc('starts')->orderByDesc('id')->paginate(15);
        self::attachPhotos($events);
        $rsvps = $user ? DB::table('rsvps')->where('user_id', $user->id)->whereIn('event_id', $events->pluck('id'))->pluck('state', 'event_id') : [];

        return response()->view('events.index', compact('events', 'rsvps'))->header('Cache-Control', 'private, no-store');
    }

    private function viewableEvent(int $id, ?User $user): object
    {
        $query = DB::table('events')->where('id', $id);
        if (! ($user?->allowed('editEvent') || $user?->allowed('publishEvent') || $user?->allowed('rsvp') || $user?->allowed('cancelEvent'))) {
            $query->where('state', 'published');
        }

        return $query->firstOrFail();
    }

    public function show(Request $r, int $id)
    {
        $u = $r->user();
        if ($u && ! $u->canBrowse()) {
            return redirect('/status');
        }
        $event = $this->viewableEvent($id, $u);
        self::attachPhotos([$event]);
        $rows = DB::table('rsvps')->where('event_id', $id);
        $states = ['confirmed', 'maybe', 'waiting'];
        if ($u) {
            $r->validate(['attendee' => 'nullable|string|max:90', 'reply' => 'nullable|in:confirmed,maybe,declined']);
            $states[] = 'declined';
        }
        if ($event->state === 'published' && $r->isMethod('GET') && ! $r->ajax() && ! $r->prefetch()
            && ! $r->hasAny(['attendee', 'attending', 'reply', 'queue'])
            && ! $r->session()->has('ok') && ! $r->session()->has('errors')
            && ! preg_match('/bot|crawler|spider|facebookexternalhit|WhatsApp|preview|curl\/|wget\//i', (string) $r->userAgent())) {
            $event->view_count += DB::table('events')->where(['id' => $id, 'state' => 'published'])->increment('view_count');
        }
        $counts = (clone $rows)->whereIn('state', $states)
            ->groupBy('state')->pluck(DB::raw('count(*) as total'), 'state');
        $confirmedCount = $counts->get('confirmed', 0);
        if (! $u) {
            // Only aggregate totals are public. Do not load the roster or member data.
            return response()->view('events.show', compact('event', 'confirmedCount', 'counts'))->header('Cache-Control', 'private, no-store');
        }

        $mine = (clone $rows)->where('user_id', $u->id)->first();
        $position = $mine?->state === 'waiting' ? (clone $rows)->where('state', 'waiting')->where('id', '<=', $mine->id)->count() : null;
        $reply = $r->input('reply') ?: 'confirmed';
        $attendees = $waiting = null;
        $profiles = collect();
        if ($u->state === 'active' || $reply === 'confirmed') {
            $people = $rows->join('users', 'users.id', '=', 'rsvps.user_id')->whereIn('users.state', User::BROWSING_STATES);
            $waiting = $u->allowed('rsvp') ? (clone $people)->where('rsvps.state', 'waiting')->orderBy('rsvps.id')
                ->paginate(8, ['users.id', 'users.name'], 'queue')->withQueryString()->fragment('event-queue') : null;
            $people->where('rsvps.state', $reply);
            if ($reply !== 'confirmed') {
                // Restrict before searching and paginating so a name cannot reveal a private reply.
                $people->where('rsvps.share_reply', true);
            }
            if ($r->filled('attendee')) {
                DB::connection()->getPdo()->sqliteCreateFunction('mtc_fold', MemberSearch::fold(...), 1);
                $people->whereRaw('instr(mtc_fold(users.name), ?) > 0', [MemberSearch::fold($r->attendee)]);
            }
            $attendees = $people->orderByDesc('rsvps.id')
                ->paginate(8, ['users.id', 'users.name'], 'attending')->withQueryString()->fragment('event-attending');
            if ($u->state === 'active') {
                $ids = $attendees->pluck('id')->merge($waiting?->pluck('id') ?? []);
                $profiles = User::visible($u)->whereKey($ids->all())->get(['id', 'name', 'state', 'profile'])->keyBy('id');
            }
        }

        return response()->view('events.show', compact('event', 'mine', 'position', 'attendees', 'waiting', 'confirmedCount', 'profiles', 'reply', 'counts'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'same-origin');
    }

    public function calendar(Request $request, int $id)
    {
        $user = $request->user();
        abort_if($user && ! $user->canBrowse(), 404);
        $event = DB::table('events')->where(['id' => $id, 'state' => 'published'])->firstOrFail();

        return response(EventCalendar::file($event), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'attachment; filename="dtc-meetup-'.$id.'.ics"',
        ]);
    }

    public function cover(Request $request, int $id)
    {
        $user = $request->user();
        abort_if($user && ! $user->canBrowse(), 404);
        $event = $this->viewableEvent($id, $user);
        if ($user) {
            return privateImage($event->cover);
        }

        abort_unless($event->cover, 404);

        return response(ShareImage::jpeg($event->cover, 'cover'), 200, [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function publicCover(int $id)
    {
        $path = DB::table('events')->where(['id' => $id, 'state' => 'published', 'public_preview' => true])->where('ends', '>', now())->value('cover');
        abort_unless($path, 404);

        return response(ShareImage::jpeg($path, 'cover'), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    public static function promote($e): void
    {
        if ($e->state !== 'published' || now()->gte($e->starts)) {
            return;
        }
        $rows = DB::table('rsvps')->where('event_id', $e->id);
        $count = (clone $rows)->where('state', 'confirmed')->count();
        $slots = $e->capacity === null ? PHP_INT_MAX : max(0, $e->capacity - $count);
        if (! $slots) {
            return;
        }
        // Encrypted numbers must be validated after hydration. Scan past ineligible
        // entries without changing their original queue position.
        $queue = User::join('rsvps', 'rsvps.user_id', '=', 'users.id')
            ->where('rsvps.event_id', $e->id)->where('rsvps.state', 'waiting')
            ->whereIn('users.state', User::BROWSING_STATES)->whereNotNull('users.whatsapp')
            ->select(['users.id', 'users.whatsapp', 'rsvps.id as queue_id'])
            ->lazyById(50, 'rsvps.id', 'queue_id');
        foreach ($queue as $w) {
            if (! internationalPhone($w->whatsapp, mobileOnly: true)) {
                continue;
            }
            $changed = DB::table('rsvps')->where(['id' => $w->queue_id, 'state' => 'waiting'])
                ->update(['state' => 'confirmed', 'updated_at' => now()]);
            if ($changed) {
                inform($w->id, 'دورك جه واتأكد مكانك في المناسبة', '/events/'.$e->id);
                if (--$slots === 0) {
                    break;
                }
            }
        }
    }

    // Called in the transaction that saved a previously missing mobile number.
    public static function recheckWaiting(int $uid): void
    {
        $ids = DB::table('rsvps')->where(['user_id' => $uid, 'state' => 'waiting'])->select('event_id');
        $events = DB::table('events')->whereIn('id', $ids)->where('state', 'published')
            ->where('starts', '>', now())->orderBy('id')->lockForUpdate()->get();
        foreach ($events as $event) {
            self::promote($event);
        }
    }

    public static function removeMember(int $uid): void
    {
        foreach (DB::table('rsvps')->where('user_id', $uid)->orderBy('event_id')->pluck('event_id') as $id) {
            $e = DB::table('events')->lockForUpdate()->find($id);
            DB::table('rsvps')->where(['event_id' => $id, 'user_id' => $uid])->delete();
            if ($e) {
                self::promote($e);
            }
        }
    }

    public function rsvp(Request $r, int $id)
    {
        $r->validate(['action' => 'required|in:join,wait,maybe,declined,leave,complete']);
        $message = DB::transaction(function () use ($id, $r) {
            $u = User::lockForUpdate()->findOrFail(auth()->id());
            abort_unless($u->canBrowse(), 403);
            $event = DB::table('events')->where('state', 'published')->lockForUpdate()->find($id);
            abort_unless($event, 404);
            ensureThat(now()->lt($event->starts), 'التسجيل في المناسبة اتقفل.');
            $uid = $u->id;
            if ($r->filled('remove')) {
                checkedAccess('rsvp');
                $uid = $r->integer('remove');
                abort_unless($r->action === 'leave', 422);
            }
            $key = ['event_id' => $id, 'user_id' => $uid];
            $rows = DB::table('rsvps')->where($key);
            if ($r->action === 'leave') {
                $rows->delete();
                self::promote($event);
                if ($uid !== $u->id) {
                    recordAction('إلغاء تسجيل', $id, (string) $uid);
                    inform($uid, 'اتلغى تسجيلك في المناسبة', '/events/'.$id);
                }

                return 'تم إلغاء المشاركة.';
            }
            $current = $rows->value('state');
            if (in_array($r->action, ['maybe', 'declined'], true)) {
                // Forms opened before the visibility change still submit private replies.
                $values = ['state' => $r->action, 'share_reply' => $r->boolean('share_reply')];
                if ($current) {
                    $rows->update($values + ['updated_at' => now()]);
                } else {
                    $rows->insert($key + $values + ['created_at' => now()]);
                }
                if ($current === 'confirmed') {
                    self::promote($event);
                }

                return $r->action === 'maybe' ? 'سجّلنا ردك «يمكن أحضر».' : 'سجّلنا ردك «مش هحضر».';
            }
            $registered = in_array($current, ['confirmed', 'waiting'], true);
            if ($r->action === 'complete') {
                ensureThat($registered, 'اتغيّر تسجيلك. راجع ردّك الحالي.');
            } elseif ($registered) {
                return 'إنت مسجل بالفعل.';
            }
            MemberBasics::complete($u, $r);
            if ($u->wasChanged('whatsapp')) {
                self::recheckWaiting($u->id);
            }
            if ($r->action === 'complete') {
                if ($current === 'waiting' && $rows->value('state') === 'confirmed') {
                    return 'اتحفظت بياناتك واتأكد مكانك في اللقاء.';
                }

                return 'اتحفظت بياناتك من غير تغيير تسجيلك.';
            }
            // A new queue entry belongs at the end, regardless of when the user answered maybe.
            if ($current) {
                $rows->delete();
            }
            self::promote($event);
            $full = $event->capacity !== null && DB::table('rsvps')->where(['event_id' => $id, 'state' => 'confirmed'])->count() >= $event->capacity;
            ensureThat(! $full || $r->action === 'wait', 'العدد اكتمل. تقدر تنضم لقائمة الانتظار.');
            $rows->insert($key + ['state' => $full ? 'waiting' : 'confirmed', 'created_at' => now()]);

            return $full ? 'انضمّيت لقائمة الانتظار.' : 'سجّلت حضورك.';
        }, 3);

        return back()->with('ok', $message);
    }

    public function edit($id = null)
    {
        checkedAccess('editEvent');

        return view('events.edit', ['gallery' => self::publishedPhotos(), 'event' => $id ? DB::table('events')->where('id', $id)->firstOrFail() : null]);
    }

    public function save(Request $r, $id = null)
    {
        checkedAccess('editEvent');
        $data = $r->validate([
            'title' => 'required|string|max:140',
            'description' => 'required|string|max:5000',
            'agenda' => 'nullable|string|max:5000',
            'place' => 'required|string|max:200',
            'map_url' => 'nullable|string|max:4096|url:http,https',
            'capacity' => 'nullable|integer|min:1|max:20000',
            'actual_attendance' => 'nullable|integer|min:0|max:1000000',
            'gallery_photos' => 'nullable|array|max:30',
            'gallery_photos.*' => ['string', 'distinct', Rule::in(self::publishedPhotos())],
            'starts' => 'required|date',
            'ends' => 'required|date|after:starts',
        ], [
            'map_url.url' => 'اكتب رابط خريطة كامل يبدأ بـ https:// أو http://.',
            'map_url.max' => 'الرابط طويل جدًا. جرّب رابط المشاركة المختصر من الخريطة.',
        ]);
        if ($r->has('gallery_control') || isset($data['gallery_photos'])) {
            $data['gallery_photos'] = empty($data['gallery_photos']) ? null : json_encode(array_values($data['gallery_photos']), JSON_THROW_ON_ERROR);
        }
        if ($r->date('ends')->isFuture()) {
            ensureThat(! isset($data['actual_attendance']) && ! isset($data['gallery_photos']), 'عدد الحضور الفعلي وصور اللقاء متاحين بعد انتهاء المناسبة.');
        }
        $r->validate(['cover' => 'required_if:cover_selected,1|nullable|image|mimes:jpg,png,jpeg,webp|max:4096'], [
            'cover.required_if' => 'الغلاف ما وصلش. اختار الصورة تاني قبل الحفظ.',
            'cover.*' => 'اختار صورة JPG أو PNG أو WebP بحد أقصى 4 MB.',
        ]);
        if ($r->hasFile('cover')) {
            $data['cover'] = savePrivate($r->file('cover'), 'events');
            ensureThat(Storage::disk('local')->size($data['cover']) === $r->file('cover')->getSize(), 'رفع الغلاف ما اكتملش. جرّب تاني.');
        }
        if ($r->user()->allowed('publishEvent') && $r->has('preview_control')) {
            $data['public_preview'] = $r->boolean('public_preview');
        }
        foreach (['starts', 'ends'] as $f) {
            $data[$f] = $r->date($f)->toDateTimeString();
        }
        $id = DB::transaction(function () use ($data, $id) {
            if (! $id) {
                return DB::table('events')->insertGetId($data + ['author' => auth()->id(), 'created_at' => now()]);
            }
            $e = DB::table('events')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($e->state === 'published') {
                checkedAccess('publishEvent');
            }
            abort_if($e->state === 'cancelled', 409);
            $regs = DB::table('rsvps')->where('event_id', $id);
            ensureThat(empty($data['capacity']) || $data['capacity'] >= (clone $regs)->where('state', 'confirmed')->count(), 'السعة أقل من عدد المسجلين.');
            DB::table('events')->where('id', $id)->update($data + ['updated_at' => now()]);
            if ($e->starts !== $data['starts'] || $e->place !== $data['place'] || $e->ends !== $data['ends']) {
                foreach ($regs->where('state', '!=', 'declined')->pluck('user_id') as $uid) {
                    inform($uid, 'تغيير في موعد أو مكان مناسبة مسجل فيها', '/events/'.$id);
                }
            }
            self::promote(DB::table('events')->find($id));

            return $id;
        });
        recordAction('حفظ مناسبة', $id);

        return redirect('/events/'.$id)->with('ok', isset($data['cover']) ? 'تم حفظ المناسبة والغلاف.' : 'تم حفظ المناسبة.');
    }

    public function decide(Request $r, int $id)
    {
        $publishing = $r->action === 'publish';
        $r->validate(['action' => 'required|in:publish,cancel']);
        checkedAccess($publishing ? 'publishEvent' : 'cancelEvent');
        DB::transaction(function () use ($id, $publishing) {
            $e = DB::table('events')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_if($e->state === 'cancelled', 409);
            if ($publishing) {
                ensureThat($e->state === 'draft' && (now()->lt($e->starts) || now()->gte($e->ends)), 'النشر متاح قبل بداية اللقاء أو بعد انتهائه كلقاء سابق.');
            }
            DB::table('events')->where('id', $id)->update(['state' => $publishing ? 'published' : 'cancelled', 'updated_at' => now()]);
            if (! $publishing) {
                foreach (DB::table('rsvps')->where('event_id', $id)->where('state', '!=', 'declined')->pluck('user_id') as $uid) {
                    inform($uid, 'تم إلغاء مناسبة مسجل فيها', '/alerts', $e->title);
                }
                DB::table('rsvps')->where('event_id', $id)->delete();
            }
            recordAction($publishing ? 'نشر مناسبة' : 'إلغاء مناسبة', $id);
        });

        return redirect('/admin/events')->with('ok', 'تم تحديث حالة المناسبة.');
    }
}
