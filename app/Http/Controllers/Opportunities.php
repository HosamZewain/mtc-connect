<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MemberSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Opportunities extends Controller
{
    public static function visible(User $u)
    {
        return DB::table('opportunities')->where('state', 'published')->whereIn('user_id', User::visible($u)->select('id'));
    }

    public static function withAuthor($query)
    {
        return $query->addSelect(['author_name' => User::select('name')->whereColumn('users.id', 'opportunities.user_id')]);
    }

    public function index(Request $r)
    {
        $r->validate(['kind' => 'nullable|string|max:80', 'q' => 'nullable|string|max:140']);
        $mine = $r->user()->state === 'active' && $r->boolean('mine');
        $interested = $r->user()->state === 'active' && ! $mine && $r->boolean('interested');
        $q = $mine ? DB::table('opportunities')->where('user_id', auth()->id()) : self::visible($r->user());
        $closed = 0;
        if ($interested) {
            $sent = DB::table('interests')->where('user_id', auth()->id());
            $q->whereIn('id', (clone $sent)->select('opportunity_id'))->select('opportunities.*')
                ->selectSub((clone $sent)->whereColumn('opportunity_id', 'opportunities.id')->select('created_at')->limit(1), 'sent_at')->latest('sent_at');
            $closed = DB::table('opportunities')->where('state', 'closed')->whereIn('id', $sent->select('opportunity_id'))
                ->whereIn('user_id', User::visible($r->user())->select('id'))->count();
        }
        foreach (['kind' => 'kind', 'q' => 'title'] as $key => $field) {
            if (! $r->filled($key)) {
                continue;
            }
            $match = fn ($query, $column) => $key === 'q'
                ? MemberSearch::whereFolded($query, $column, $r->q)
                : $query->where($column, $r->kind);
            $q->where(function ($w) use ($mine, $field, $match) {
                $match($w, 'published->'.$field);
                if ($mine) {
                    $w->orWhere(fn ($d) => $match($d->whereNull('published'), 'pending->'.$field));
                }
            });
        }
        $opps = self::withAuthor($q)->latest('published_at')->latest('id')->paginate(12)->withQueryString();

        return view('opps.index', compact('opps', 'mine', 'interested', 'closed'));
    }

    public function edit(Request $r, $id = null)
    {
        $row = $id ? DB::table('opportunities')->where('id', $id)->where('user_id', auth()->id())->where('state', '!=', 'closed')->firstOrFail() : null;
        $data = json_decode($row?->pending ?? $row?->published ?? '{}', true);

        return view('opps.edit', compact('data', 'row'));
    }

    public function save(Request $r, $id = null)
    {
        $data = $r->validate(['title' => 'required|string|max:140', 'kind' => ['required', Rule::in(config('mtc.kinds'))], 'description' => 'required|string|min:10|max:3000', 'place' => 'nullable|string|max:120', 'payment' => ['required', Rule::in(array_keys(config('mtc.payments')))], 'skills' => 'nullable|string|max:200']);
        $id = DB::transaction(function () use ($id, $data) {
            $row = $id ? DB::table('opportunities')->where('id', $id)->where('user_id', auth()->id())->where('state', '!=', 'closed')->lockForUpdate()->firstOrFail() : null;
            $v = ['pending' => json_encode($data, JSON_UNESCAPED_UNICODE), 'state' => $row?->published ? 'published' : 'pending', 'note' => null, 'updated_at' => now()];
            if ($id) {
                DB::table('opportunities')->where('id', $id)->update($v);

                return $id;
            }

            return DB::table('opportunities')->insertGetId($v + ['user_id' => auth()->id(), 'created_at' => now()]);
        });

        return redirect('/opportunities?mine=1')->with('ok', 'الفرصة دلوقتي قيد المراجعة.');
    }

    public function show(Request $r, int $id)
    {
        $u = $r->user();
        $row = DB::table('opportunities')->find($id);
        abort_unless($row && (($u->state === 'active' && $row->user_id === $u->id) || self::visible($u)->where('id', $id)->exists()), 404);
        $owner = User::findOrFail($row->user_id);
        $interests = $owner->is($u) ? DB::table('interests')->where('opportunity_id', $id)->whereIn('user_id', User::visible($u)->select('id'))->latest('id')->get() : collect();
        $people = User::whereIn('id', $interests->pluck('user_id'))->get()->keyBy('id');
        $sent = DB::table('interests')->where(['user_id' => $u->id, 'opportunity_id' => $id])->exists();
        $data = json_decode($row->published ?? $row->pending, true);

        return view('opps.show', compact('row', 'data', 'owner', 'interests', 'sent', 'people'));
    }

    public function interest(Request $r, int $id)
    {
        $r->validate(['message' => 'required|string|min:5|max:1000']);
        if (preg_match('/[\w.-]+@[\w.-]+|(?:\d[\s()-]*){8,}/u', $r->message)) {
            throw ValidationException::withMessages(['message' => 'شارك بيانات التواصل بعد قبول طلب التواصل.']);
        }
        DB::transaction(function () use ($r, $id) {
            $row = self::visible($r->user())->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_if($row->user_id === auth()->id(), 403);
            ensureThat(! $r->user()->hidden, 'أظهر بروفايلك الأول عشان صاحب الفرصة يقدر يشوفه.');
            ensureThat(DB::table('interests')->insertOrIgnore(['user_id' => auth()->id(), 'opportunity_id' => $id, 'seen_version' => $row->published, 'message' => $r->message, 'created_at' => now()]), 'سبق إرسال اهتمامك بالفرصة.');
            inform($row->user_id, 'رسالة اهتمام جديدة بفرصتك', '/opportunities/'.$id);
        });

        return back()->with('ok', 'تم إرسال اهتمامك.');
    }

    public function decide(Request $r, int $id)
    {
        DB::transaction(function () use ($r, $id) {
            $row = DB::table('opportunities')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_if($row->state === 'closed', 409);
            if ($r->action === 'close') {
                if ($row->user_id !== auth()->id()) {
                    checkedAccess('closeOpp');
                }
                $v = ['state' => 'closed', 'closed_by' => auth()->id()];
            } else {
                checkedAccess('publishOpp');
                abort_unless($row->pending && ! $row->note, 409);
                ensureThat(hash_equals(hash('sha256', $row->pending), (string) $r->version), 'اتغيرت النسخة. راجع أحدث تعديل الأول.');
                $v = ['reviewer' => auth()->id()];
                if ($r->action === 'publish') {
                    $v += ['published' => $row->pending, 'published_at' => $row->published_at ?? now(), 'pending' => null, 'state' => 'published', 'note' => null];
                } else {
                    $r->validate(['action' => 'in:revise,rejected', 'note' => 'required|string|max:400']);
                    $v += ['state' => $row->published ? 'published' : $r->action, 'note' => $r->note];
                }
            }
            DB::table('opportunities')->where('id', $id)->update($v + ['updated_at' => now()]);
            recordAction('فرصة '.$r->action, $id);
            inform($row->user_id, 'تم تحديث حالة الفرصة', '/opportunities/'.$id, $r->note);
        });

        return back()->with('ok', 'تم تحديث الفرصة.');
    }
}
