<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MemberSearch;
use App\Support\ShareImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Events extends Controller
{
    public static function withAttendance(array $columns = ['events.*'])
    {
        return DB::table('events')->select($columns)->selectSub(
            DB::table('rsvps')->selectRaw('count(*)')->whereColumn('event_id', 'events.id')->where('state', 'confirmed'),
            'confirmed_count'
        );
    }

    public function index()
    {
        $events = self::withAttendance()->where('state', 'published')->orderByRaw('case when ends >= ? then 0 else 1 end', [now()])->orderBy('starts')->paginate(15);

        $rsvps = DB::table('rsvps')->where('user_id', auth()->id())->whereIn('event_id', $events->pluck('id'))->pluck('state', 'event_id');

        return view('events.index', compact('events', 'rsvps'));
    }

    public function show(Request $r, int $id)
    {
        $event = DB::table('events')->where('id', $id)->firstOrFail();
        $u = $r->user();
        abort_unless($event->state === 'published' || $u->allowed('editEvent') || $u->allowed('publishEvent') || $u->allowed('rsvp') || $u->allowed('cancelEvent'), 404);
        $r->validate(['attendee' => 'nullable|string|max:90']);
        $rows = DB::table('rsvps')->where('event_id', $id);
        $mine = (clone $rows)->where('user_id', $u->id)->first();
        $position = $mine?->state === 'waiting' ? (clone $rows)->where('state', 'waiting')->where('id', '<=', $mine->id)->count() : null;
        $confirmedCount = (clone $rows)->where('state', 'confirmed')->count();
        $attendees = $waiting = null;
        $profiles = collect();
        if ($u->state === 'active') {
            $people = $rows->join('users', 'users.id', '=', 'rsvps.user_id')->whereIn('users.state', User::BROWSING_STATES);
            $waiting = $u->allowed('rsvp') ? (clone $people)->where('rsvps.state', 'waiting')->orderBy('rsvps.id')
                ->paginate(8, ['users.id', 'users.name'], 'queue')->withQueryString()->fragment('event-queue') : null;
            if ($r->filled('attendee')) {
                DB::connection()->getPdo()->sqliteCreateFunction('mtc_fold', MemberSearch::fold(...), 1);
                $people->whereRaw('instr(mtc_fold(users.name), ?) > 0', [MemberSearch::fold($r->attendee)]);
            }
            $attendees = $people->where('rsvps.state', 'confirmed')->orderByDesc('rsvps.id')
                ->paginate(8, ['users.id', 'users.name'], 'attending')->withQueryString()->fragment('event-attending');
            $ids = $attendees->pluck('id')->merge($waiting?->pluck('id') ?? []);
            $profiles = User::visible($u)->whereKey($ids->all())->get(['id', 'name', 'state', 'profile'])->keyBy('id');
        }

        return view('events.show', compact('event', 'mine', 'position', 'attendees', 'waiting', 'confirmedCount', 'profiles'));
    }

    public function cover(int $id)
    {
        $e = DB::table('events')->find($id);
        abort_unless($e && ($e->state === 'published' || auth()->user()->allowed('editEvent') || auth()->user()->allowed('publishEvent') || auth()->user()->allowed('rsvp') || auth()->user()->allowed('cancelEvent')), 404);

        return privateImage($e->cover);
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
        $queue = (clone $rows)->where('state', 'waiting')->whereIn('user_id', User::whereIn('state', User::BROWSING_STATES)->select('id'))->orderBy('id')->limit($slots)->get();
        foreach ($queue as $w) {
            DB::table('rsvps')->where('id', $w->id)->update(['state' => 'confirmed', 'updated_at' => now()]);
            inform($w->user_id, 'دورك جه واتأكد مكانك في المناسبة', '/events/'.$e->id);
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
        $r->validate(['action' => 'required|in:join,wait,maybe,declined,leave']);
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
                if ($current) {
                    $rows->update(['state' => $r->action, 'updated_at' => now()]);
                } else {
                    $rows->insert($key + ['state' => $r->action, 'created_at' => now()]);
                }
                if ($current === 'confirmed') {
                    self::promote($event);
                }

                return $r->action === 'maybe' ? 'سجّلنا ردك «يمكن أحضر».' : 'سجّلنا ردك «مش هحضر».';
            }
            if (in_array($current, ['confirmed', 'waiting'], true)) {
                return 'إنت مسجل بالفعل.';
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

        return view('events.edit', ['event' => $id ? DB::table('events')->where('id', $id)->firstOrFail() : null]);
    }

    public function save(Request $r, $id = null)
    {
        checkedAccess('editEvent');
        $data = $r->validate(['title' => 'required|string|max:140', 'description' => 'required|string|max:5000', 'place' => 'required|string|max:200', 'capacity' => 'nullable|integer|min:1|max:20000', 'starts' => 'required|date', 'ends' => 'required|date|after:starts']);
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
                ensureThat($e->state === 'draft' && now()->lt($e->starts), 'راجع حالة المناسبة وميعادها.');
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
