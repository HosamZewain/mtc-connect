<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DevicePush;
use Illuminate\Http\Request;
use Illuminate\Support\{
    Carbon,
    Facades\DB
};
use Illuminate\Validation\ValidationException;

class SocialController extends Controller
{
    public function inbox(Request $r)
    {
        $u = $r->user();
        $rows = DB::table('connections')->where(fn($q) => $q->where('sender', $u->id)->orWhere('recipient', $u->id))->whereIn('state', ['pending', 'accepted'])->latest('id')->get();
        $others = User::visible($u)->whereIn('id', $rows->pluck('sender')->merge($rows->pluck('recipient')))->get()->keyBy('id');

        return view('people.inbox', compact('rows', 'others', 'u'));
    }

    public static function retryAt(User $sender, User $recipient)
    {
        $date = DB::table('connections')->where('pair', pairKey($sender->id, $recipient->id))
            ->where('sender', $sender->id)->whereIn('state', ['declined', 'withdrawn', 'expired'])
            ->where('updated_at', '>', now()->subDays(30))->max('updated_at');

        return $date ? Carbon::parse($date)->addDays(30) : null;
    }

    public function connect(Request $r, User $person)
    {
        $u = $r->user();
        $r->validate(['reason' => 'required|string|max:120', 'message' => 'required|string|min:10|max:900']);
        foreach (['reason', 'message'] as $key) {
            if (preg_match('/[\w.-]+@[\w.-]+|(?:\d[\s()-]*){8,}/u', $r->input($key))) {
                throw ValidationException::withMessages([$key => 'احذف بيانات التواصل قبل الإرسال، هتتشارك بعد القبول.']);
            }
        }
        DB::transaction(function () use ($r, $u, $person) {
            $both = User::whereIn('id', [$u->id, $person->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $person = $both->get($person->id);
            $u = $both->get($u->id);
            abort_unless($u && $person && ! $u->is($person) && $u->sees($person) && ! $u->hidden, 404);
            ensureThat($person->available && $person->whatsapp && $u->whatsapp, 'طلبات التواصل مش متاحة حاليًا. استكمل بيانات التواصل.');
            ensureThat(! $u->connection($person), 'عندكم اتصال أو طلب قائم بالفعل.');
            $pair = pairKey($u->id, $person->id);
            if ($retry = self::retryAt($u, $person)) {
                ensureThat(false, 'تقدر تعيد الطلب يوم ' . startsOn($retry));
            }
            ensureThat(DB::table('connections')->where('sender', $u->id)->where('created_at', '>=', today())->count() < (int) setting('limit', 10), 'وصلت للحد اليومي لطلبات التواصل.');
            DB::table('connections')->insert(['sender' => $u->id, 'recipient' => $person->id, 'reason' => $r->reason, 'message' => $r->message, 'pair' => $pair, 'state' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            inform($person->id, 'عندك طلب تواصل جديد', '/connections');
        }, 3);

        return redirect('/connections')->with('ok', 'اتبعت طلب التواصل.');
    }

    public function respond(Request $r, int $id)
    {
        $u = $r->user();
        DB::transaction(function () use ($r, $u, $id) {
            $row = DB::table('connections')->lockForUpdate()->find($id);
            abort_unless($row && in_array($u->id, [$row->sender, $row->recipient]), 404);
            $incoming = $u->id === $row->recipient;
            $person = User::findOrFail($incoming ? $row->sender : $row->recipient);
            $state = $r->action;
            $allowed = $row->state === 'accepted' ? ['ended'] : ($row->state === 'pending' ? ($incoming ? ['accepted', 'declined'] : ['withdrawn']) : []);
            abort_unless(in_array($state, $allowed, true), 403);
            if ($state === 'accepted') {
                ensureThat($u->sees($person) && ! $u->hidden && $u->whatsapp && $person->whatsapp, 'الطلب غير متاح.');
                inform($person->id, 'تم قبول طلب التواصل', '/connections');
            }
            DB::table('connections')->where('id', $id)->update(['state' => $state, 'updated_at' => now()]);
        });

        return back()->with('ok', match ($r->action) {
            'accepted' => 'تم قبول التواصل. افتح بيانات التواصل من جهات اتصالي.',
            'withdrawn' => 'سحبت الطلب. تقدر تبعت تاني يوم ' . startsOn(now()->addDays(30)),
            'declined' => 'تم الاعتذار عن الطلب.',
            default => 'تم إنهاء الاتصال.'
        });
    }

    public function block(Request $r, User $person)
    {
        $u = $r->user();
        abort_if($u->is($person), 403);
        $key = ['user_id' => $u->id, 'target' => $person->id];
        if ($r->action === 'unblock') {
            DB::table('blocks')->where($key)->delete();

            return back()->with('ok', 'اتشال الحظر من غير استرجاع أي علاقة قديمة.');
        }
        abort_unless($u->sees($person), 404);
        DB::transaction(function () use ($person, $u, $key) {
            User::whereIn('id', [$person->id, $u->id])->orderBy('id')->lockForUpdate()->get();
            DB::table('blocks')->insertOrIgnore($key + ['created_at' => now()]);
            DB::table('connections')->where('pair', pairKey($u->id, $person->id))->whereIn('state', ['accepted', 'pending'])->update(['state' => 'blocked', 'updated_at' => now()]);
        });

        return redirect('/settings')->with('ok', 'تم حظر العضو.');
    }

    public function report(Request $r)
    {
        $r->validate(['kind' => 'required|in:profile,opportunity,connection,interest', 'target' => 'required|integer', 'message' => 'required|string|min:3|max:900']);
        $u = $r->user();
        $id = $r->integer('target');
        if ($r->kind === 'profile') {
            $subject = $id;
        }
        if ($r->kind === 'opportunity') {
            $subject = OpportunitiesController::visible($u)->where('id', $id)->firstOrFail()->user_id;
        }
        if ($r->kind === 'connection') {
            $c = DB::table('connections')->where('recipient', $u->id)->where('id', $id)->firstOrFail();
            $subject = $c->sender;
        }
        if ($r->kind === 'interest') {
            $i = DB::table('interests')->whereIn('opportunity_id', DB::table('opportunities')->where('user_id', $u->id)->select('id'))->where('id', $id)->firstOrFail();
            $subject = $i->user_id;
        }
        abort_unless($subject !== $u->id && $u->sees(User::findOrFail($subject)), 404);
        DB::table('reports')->insert(['user_id' => $u->id, 'kind' => $r->kind, 'target' => $id, 'subject' => $subject, 'message' => $r->message, 'created_at' => now()]);

        return back()->with('ok', 'وصل البلاغ للإدارة.');
    }

    public function alerts(Request $r)
    {
        $inbox = DB::table('alerts')->where('user_id', $r->user()->id);
        if ($r->ajax() && $r->boolean('recent')) {
            $unread = (clone $inbox)->whereNull('seen')->count();
            $alerts = $inbox->latest('id')->limit(5)->get(['id', 'title', 'body', 'created_at', 'seen']);

            return view('partials.recent-alerts', compact('alerts', 'unread'));
        }

        $alerts = $inbox->latest('id')->paginate(24);

        return view('alerts', compact('alerts'));
    }

    public function openAlert(int $id)
    {
        $item = DB::table('alerts')->where('user_id', auth()->id())->where('id', $id);
        $alert = $item->firstOrFail();
        $item->whereNull('seen')->update(['seen' => now()]);

        return redirect($alert->path);
    }

    public function read()
    {
        DB::table('alerts')->where('user_id', auth()->id())->whereNull('seen')->update(['seen' => now()]);

        return back();
    }

    private function currentDevice(Request $r)
    {
        $r->validate(['endpoint' => 'required|string|max:1800']);

        return DB::table('subscriptions')->where(['user_id' => $r->user()->id, 'fingerprint' => hash('sha256', $r->input('endpoint'))])->first();
    }

    public function pushStatus(Request $r)
    {
        $device = $this->currentDevice($r);
        if ($device) {
            $r->session()->put('push_key', $device->fingerprint);
        }

        return response()->json(['enabled' => (bool) $device]);
    }

    public function testPush(Request $r, DevicePush $sender)
    {
        $r->validate(['test' => 'required|uuid']);
        $device = $this->currentDevice($r);
        abort_unless($device, 410);
        try {
            $sent = $sender->send($device, ['title' => 'DTC Connect', 'body' => 'إشعار تجريبي وصل لجهازك بنجاح.', 'test' => $r->input('test')]);
        } catch (\Throwable) {
            return response()->json(['message' => 'تعذّر إرسال الإشعار التجريبي. حاول تاني.'], 503);
        }

        return response()->noContent($sent ? 204 : 410);
    }

    public function push(Request $r)
    {
        $u = $r->user();
        if ($r->isMethod('delete')) {
            $device = $r->filled('endpoint') ? $this->currentDevice($r) : null;
            $fingerprint = $r->filled('endpoint') ? $device?->fingerprint : session('push_key');
            DB::table('subscriptions')->where('user_id', $u->id)->where('fingerprint', $fingerprint)->delete();
            $r->session()->forget('push_key');

            return response()->noContent();
        }
        $v = $r->validate(['endpoint' => 'required|url:https|max:1800', 'keys.p256dh' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{87}=?$/D'], 'keys.auth' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{22}(?:==)?$/D']]);
        $e = parse_url($v['endpoint']);
        abort_unless(! isset($e['user']) && ! isset($e['port']) && preg_match('/^(fcm\.googleapis\.com|([a-z0-9-]+\.)*push\.services\.mozilla\.com|([a-z0-9-]+\.)*push\.apple\.com|([a-z0-9-]+\.)*notify\.windows\.com)$/iD', $e['host']), 422);
        $k = hash('sha256', $v['endpoint']);
        DB::table('subscriptions')->updateOrInsert(['fingerprint' => $k], ['user_id' => $u->id, 'payload' => encrypt(json_encode($v)), 'updated_at' => now()]);
        session(['push_key' => $k]);

        return response()->noContent();
    }
}
