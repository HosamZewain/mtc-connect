<?php

namespace App\Http\Controllers;

use App\Models\{
    Company,
    ProfileDraft,
    User
};
use App\Support\{
    AdminTable,
    CommunityStats,
    MemberSearch,
    Membership
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{
    DB,
    Storage
};
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public const NAV = [
        'dashboard' => ['لوحة الإحصائيات', 'layout-grid', 'dashboard'],
        'members' => ['العضويات', 'users', 'review', 'suspend', 'accept', 'reject', 'award'],
        'companies' => ['الشركات', 'building-2', 'reviewCompanies'],
        'opps' => ['الفرص', 'briefcase-business', 'opps', 'publishOpp', 'closeOpp'],
        'events' => ['المناسبات', 'calendar-days', 'editEvent', 'publishEvent', 'cancelEvent', 'rsvp'],
        'reports' => ['البلاغات', 'flag', 'reports'],
        'deletion' => ['طلبات الحذف', 'trash-2', 'deletion'],
        'terms' => ['قوائم الدليل', 'layers', 'terms', 'suggestions'],
        'badges' => ['الشارات', 'award', 'badges', 'award'],
        'gallery' => ['معرض اللقاءات', 'images', 'content', 'publishSite'],
        'site' => ['صفحة الزائر', 'panels-top-left', 'content', 'publishSite'],
        'news' => ['الإعلانات', 'megaphone', 'compose', 'send', 'broadcast'],
        'access' => ['الصلاحيات والحدود', 'shield-check'],
        'audit' => ['سجل الإدارة', 'files']
    ];

    public static function nav()
    {
        $u = auth()->user();

        return array_filter(self::NAV, fn($n) => $u->super || array_intersect($u->permissions ?? [], array_slice($n, 2)));
    }

    private function members(Request $r, array $states)
    {
        $canSeeDrafts = in_array('draft', $states, true);
        $filtersAvailable = $canSeeDrafts ? [...$states, 'registered', 'saved', 'visible', 'hidden'] : $states;
        $filters = $r->validate([
            'q' => 'nullable|string|max:100',
            'state' => ['nullable', Rule::in($filtersAvailable)],
            'sort' => 'nullable|in:priority,newest,oldest,visit,name',
        ]);
        $query = User::whereIn('state', $states);
        if ($canSeeDrafts) {
            // Only check the presence of a draft. Its contents stay private.
            $query->addSelect(['saved_draft' => ProfileDraft::select('user_id')->whereColumn('profile_drafts.user_id', 'users.id')]);
        }
        if (in_array($filters['state'] ?? null, ['registered', 'saved'], true)) {
            $query->where('state', 'draft')->whereIn('id', ProfileDraft::select('user_id'), 'and', $filters['state'] === 'registered');
        } elseif (in_array($filters['state'] ?? null, ['visible', 'hidden'], true)) {
            $query->where('state', 'active')->where('hidden', $filters['state'] === 'hidden');
        } elseif ($r->filled('state')) {
            $query->where('state', $filters['state']);
        }
        if ($r->filled('q')) {
            $term = MemberSearch::fold($filters['q']);
            if (preg_match('/^#?([0-9]+)$/D', $term, $matches)) {
                $query->whereKey($matches[1]);
            } else {
                DB::connection()->getPdo()->sqliteCreateFunction('mtc_fold', MemberSearch::fold(...), 1);
                $query->whereRaw("instr(mtc_fold(name || ' ' || coalesce(json_extract(profile, '$.role'), '') || ' ' || coalesce(json_extract(profile, '$.city'), '')), ?) > 0", [$term]);
            }
        }

        return match ($filters['sort'] ?? 'priority') {
            'newest' => $query,
            'oldest' => $query->oldest('id'),
            'visit' => $query->latest('last_visit_at'),
            'name' => $query->orderBy('name'),
            default => $query->orderByRaw("case when state='pending' then 0 else 1 end"),
        };
    }

    public function index(Request $r, $page = null)
    {
        $nav = self::nav();
        if (! $page) {
            return redirect('/admin/' . array_key_first($nav));
        }
        abort_unless(isset($nav[$page]), 403);
        $rows = null;
        $u = $r->user();
        $states = match (true) {
            $u->super => ['pending', 'active', 'revise', 'rejected', 'suspended', 'draft'],
            $u->allowed('review') || $u->allowed('accept') || $u->allowed('reject') => ['pending', 'active', 'revise', 'rejected', 'suspended'],
            $u->allowed('suspend') => ['active', 'suspended'],
            default => ['active'],
        };
        $q = match ($page) {
            'members' => $this->members($r, $states),
            'access' => User::where('super', false)->where('state', 'active'),
            'reports' => DB::table('reports')->where('kind', '!=', 'delete')->where('subject', '!=', $u->id)->where('user_id', '!=', $u->id)->where(fn($q) => $q->whereNull('assigned')->orWhere('assigned', $u->id))->orderByRaw("case when state='closed' then 1 else 0 end"),
            'deletion' => DB::table('reports')->where('kind', 'delete'),
            'companies' => Company::with('submitter:id,name,state')->orderByRaw("case when state='pending' then 0 else 1 end"),
            'opps' => DB::table('opportunities')->orderByRaw("case when pending is not null and state!='closed' then 0 else 1 end"),
            'terms' => DB::table('terms')->orderByRaw("case when state='pending' then 0 else 1 end"),
            'events' => EventsController::withAttendance(),
            'badges', 'audit' => DB::table($page),
            'news' => DB::table('announcements')->when(! $u->super, fn($q) => $q->where('actor', $u->id)),
            default => null
        };
        $table = $q ? AdminTable::apply($q, $r, $page) : [];
        if ($q) {
            $rows = $q->latest($page === 'deletion' ? 'reports.id' : 'id')->paginate(match ($page) {
                'members' => Membership::PAGE_SIZE,
                'terms' => 60,
                default => 18
            })->withQueryString();
        }

        $counts = [];
        if ($u->allowed('review') || $u->allowed('accept') || $u->allowed('reject')) {
            $counts['members'] = User::where('state', 'pending')->count();
        }
        if (isset($nav['companies'])) {
            $counts['companies'] = Company::where('state', 'pending')->count();
        }
        if (isset($nav['opps'])) {
            $counts['opps'] = DB::table('opportunities')->whereNotNull('pending')->whereNull('note')->where('state', '!=', 'closed')->count();
        }
        if (isset($nav['reports'])) {
            $counts['reports'] = DB::table('reports')->where('kind', '!=', 'delete')->where('subject', '!=', $u->id)->where('user_id', '!=', $u->id)->where(fn($q) => $q->whereNull('assigned')->orWhere('assigned', $u->id))->where('state', '!=', 'closed')->count();
        }
        if (isset($nav['deletion'])) {
            $counts['deletion'] = DB::table('reports')->where('kind', 'delete')->where('state', '!=', 'closed')->count();
        }

        $stats = $page === 'dashboard' ? DB::transaction(fn() => CommunityStats::snapshot($r->query('days') === '30' ? 30 : 7)) : null;

        return view('admin.index', compact('rows', 'page', 'nav', 'u', 'counts', 'states', 'stats', 'table'));
    }

    public function member(Request $r, User $person)
    {
        abort_unless(collect(['review', 'accept', 'reject', 'suspend', 'award', 'reports'])->contains(fn($p) => $r->user()->allowed($p)), 403);

        if (! $r->user()->super) {
            $staff = $r->user();
            $reviewer = $staff->allowed('review') || $staff->allowed('accept') || $staff->allowed('reject');
            $onReport = $staff->allowed('reports') && DB::table('reports')->where(['assigned' => $staff->id, 'subject' => $person->id, 'state' => 'assigned'])->exists();
            abort_unless(($reviewer && $person->state !== 'draft') || ($staff->allowed('suspend') && in_array($person->state, ['suspended', 'active'])) || ($staff->allowed('award') && $person->state === 'active') || $onReport, 403);
        }

        $viewer = $r->user();
        $data = [
            'person' => $person,
            'terms' => DB::table('terms')->pluck('label', 'id'),
            'items' => DB::table('listings')->where('user_id', $person->id)->where('private', false)->get(),
            'canOpen' => $viewer->sees($person),
        ];
        if ($viewer->super) {
            $connected = $data['canOpen'] && $viewer->connection($person)?->state === 'accepted';
            $audiences = $data['canOpen'] ? ['members'] : [];
            if ($connected || $viewer->is($person)) {
                $audiences[] = 'contacts';
            }
            if ($viewer->is($person)) {
                $audiences[] = 'hidden';
            }
            $data += [
                'mobile' => internationalPhone($person->whatsapp, mobileOnly: true),
                'hasDraft' => ProfileDraft::whereKey($person->id)->exists(),
                'links' => collect($person->p('links', []))->whereInStrict('access', $audiences),
                'canOpenCv' => in_array($person->p('cv_access'), $audiences, true),
                'works' => $data['canOpen'] ? PortfolioController::visible($person, $viewer->is($person), $connected)->get() : collect(),
                'connections' => DB::table('connections')->where('state', 'accepted')
                    ->where(fn($q) => $q->where('sender', $person->id)->orWhere('recipient', $person->id))->count(),
                'registrations' => DB::table('rsvps')->join('events', 'events.id', '=', 'rsvps.event_id')
                    ->where('rsvps.user_id', $person->id)->where('events.state', 'published')
                    ->where(fn($q) => $q->whereIn('rsvps.state', ['confirmed', 'waiting'])->orWhere('rsvps.share_reply', true))
                    ->latest('events.starts')->get(['events.id', 'events.title', 'events.starts', 'rsvps.state']),
                'opportunities' => OpportunitiesController::visible($viewer)->where('user_id', $person->id)
                    ->whereNotNull('published')->latest('published_at')->get(['id', 'published']),
                'companies' => Company::listed($viewer)->where('user_id', $person->id)
                    ->latest('published_at')->get(['id', 'published']),
            ];
        }

        return response()->view('admin.member', $data)->header('Cache-Control', 'private, no-store');
    }

    public function membershipMode(Request $r)
    {
        abort_unless($r->user()->super, 403);
        $auto = $r->validate(['mode' => 'required|in:manual,automatic'])['mode'] === 'automatic';
        DB::transaction(function () use ($auto) {
            setSetting('automatic_membership', $auto);
            recordAction('تغيير طريقة قبول العضويات', 'automatic_membership', $auto ? 'تلقائي' : 'يدوي');
        });

        return back()->with('ok', $auto ? 'اتفعّل القبول التلقائي للطلبات الجديدة.' : 'الطلبات الجديدة هتنتظر موافقة الإدارة.');
    }

    public function bulkReview(Request $r)
    {
        $input = $r->validate([
            'action' => ['required', Rule::in(array_keys(Membership::ACTIONS))],
            'members' => 'required|array|min:1|max:' . Membership::PAGE_SIZE,
            'members.*' => 'required|string|size:64',
            'note' => 'nullable|string|max:500',
            'confirm' => 'required_if:action,suspended|accepted_if:action,suspended',
        ], ['members.required' => 'اختار عضو واحد على الأقل.', 'confirm.*' => 'أكّد الإيقاف قبل التنفيذ.']);
        $action = $input['action'];
        [$state, $permission] = Membership::ACTIONS[$action];
        checkedAccess($permission);
        $selected = $input['members'];
        foreach (array_keys($selected) as $id) {
            abort_unless(is_int($id) && $id > 0, 422);
        }
        DB::transaction(function () use ($r, $selected, $action, $state, $input) {
            $members = User::whereKey(array_keys($selected))->orderBy('id')->lockForUpdate()->get();
            $stale = 'بيانات أحد الأعضاء اتغيّرت. مفيش أي قرار اتنفّذ. راجع الجدول وحدّد الأعضاء من جديد.';
            ensureThat($members->count() === count($selected), $stale);
            foreach ($members as $person) {
                abort_unless(Membership::manageable($r->user(), $person), 403);
                ensureThat($person->state === $state && hash_equals(Membership::revision($person), $selected[$person->id]), $stale);
            }
            foreach ($members as $person) {
                Membership::decide($r->user(), $person, $action, $input['note'] ?? null);
            }
        });

        return back()->with('ok', 'تم تنفيذ «' . Membership::ACTIONS[$action][2] . '» على ' . count($selected) . ' من الأعضاء.');
    }

    public function review(Request $r, User $person)
    {
        $action = $r->validate(['action' => ['required', Rule::in(array_keys(Membership::ACTIONS))], 'note' => 'nullable|string|max:500'])['action'];
        checkedAccess(Membership::ACTIONS[$action][1]);
        DB::transaction(function () use ($person, $action, $r) {
            $u = User::lockForUpdate()->findOrFail($person->id);
            if ($u->state === 'pending' && $r->has('revision')) {
                ensureThat(hash_equals(ProfileController::pendingRevision($u), (string) $r->string('revision')), 'العضو حدّث بروفايله. راجع البيانات الجديدة قبل القرار.');
            }
            Membership::decide($r->user(), $u, $action, $r->note);
        });

        return redirect('/admin/members')->with('ok', 'تم تسجيل القرار.');
    }

    public function access(Request $r)
    {
        abort_unless($r->user()->super, 403);
        if ($r->has('limit')) {
            $r->validate(['limit' => 'required|integer|min:1|max:500']);
            setSetting('limit', (int) $r->limit);
            recordAction('تغيير الحد اليومي', 'limit', (string) $r->limit);
        } else {
            $r->validate(['permissions' => 'nullable|array', 'permissions.*' => [Rule::in(array_keys(config('mtc.roles')))]]);
            $u = User::where('super', false)->where('state', 'active')->findOrFail($r->integer('user_id'));
            $u->permissions = array_values(array_unique($r->input('permissions', [])));
            $u->save();
            recordAction('تحديث صلاحيات', $u->id, implode(', ', $u->permissions));
        }

        return back()->with('ok', 'تم الحفظ.');
    }

    public function report(Request $r, int $id)
    {
        $u = $r->user();
        DB::transaction(function () use ($id, $u, $r) {
            $row = DB::table('reports')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_if($row->state === 'closed', 409);
            checkedAccess($row->kind === 'delete' ? 'deletion' : 'reports');
            if ($row->kind === 'delete') {
                abort_unless($r->action === 'delete' && $r->boolean('confirm'), 422);
                $member = User::lockForUpdate()->findOrFail($row->user_id);
                abort_if($member->super || $u->is($member) || ($member->permissions && ! $u->super), 403);
                EventsController::removeMember($member->id);
                DB::table('sessions')->where('user_id', $member->id)->delete();
                DB::table('password_reset_tokens')->where('email', $member->email)->delete();
                DB::table('reports')->where('subject', $member->id)->delete();
                DB::table('terms')->where('author', $member->id)->where('state', 'pending')->delete();
                DB::table('terms')->where('author', $member->id)->update(['author' => null]);
                $member->delete();
                DB::afterCommit(fn() => Storage::disk('local')->deleteDirectory('people/' . $member->id));
                recordAction('تنفيذ طلب حذف', $id);

                return;
            }
            abort_if(in_array($u->id, [$row->subject, $row->user_id]) || ($row->assigned && $row->assigned !== $u->id), 403);
            if ($r->action === 'assign') {
                DB::table('reports')->where('id', $id)->update(['assigned' => $u->id, 'state' => 'assigned']);
            } elseif ($r->action === 'release') {
                DB::table('reports')->where('id', $id)->update(['assigned' => null, 'state' => 'open']);
            } else {
                abort_unless($row->assigned === $u->id, 403);
                $r->validate(['decision' => 'required|string|max:500']);
                DB::table('reports')->where('id', $id)->update(['state' => 'closed', 'decision' => $r->decision, 'updated_at' => now()]);
                inform($row->user_id, 'تمت مراجعة بلاغك');
            }
            recordAction('بلاغ ' . $r->action, $id);
        });

        return back()->with('ok', 'تم تنفيذ الإجراء.');
    }

    public function term(Request $r)
    {
        $r->validate(['label' => 'required|string|max:80', 'kind' => ['required', Rule::in(array_keys(config('mtc.categories')))], 'alias' => 'nullable|string|max:120', 'state' => 'required|in:active,archived,rejected']);
        $item = $r->id ? DB::table('terms')->where('id', $r->integer('id'))->firstOrFail() : null;
        checkedAccess($item?->state === 'pending' ? 'suggestions' : 'terms');
        $kind = $item?->kind ?? $r->kind;
        ensureThat(! DB::table('terms')->where(['kind' => $kind, 'label' => $r->label])->where('id', '!=', $item?->id ?? 0)->exists(), 'الاسم مستخدم.');
        DB::table('terms')->updateOrInsert(['id' => $item?->id], ['kind' => $kind, 'label' => $r->label, 'alias' => $r->alias, 'state' => $r->state, 'updated_at' => now()]);
        if ($item?->author) {
            inform($item->author, 'اقتراحك في الدليل · ' . stateLabel($r->state));
        }
        recordAction('تعديل قائمة', $kind, $r->label);

        return back()->with('ok', 'اتحدّثت القائمة.');
    }

    public function badge(Request $r)
    {
        checkedAccess('badges');
        $b = $r->validate(['name' => 'required|string|max:45', 'color' => ['required', 'regex:/^#[a-f0-9]{6}$/iD'], 'icon' => 'required|in:star,award,badge-check,heart,users,calendar-check,megaphone,shield,handshake,sparkles']);
        $id = $r->integer('id');
        ensureThat(! DB::table('badges')->where('name', $b['name'])->where('id', '!=', $id)->exists(), 'اسم الشارة مستخدم.');
        if ($id) {
            DB::table('badges')->where('id', $id)->update($b);
        } else {
            DB::table('badges')->insert($b + ['created_at' => now()]);
        }
        recordAction('حفظ شارة', $b['name']);

        return back()->with('ok', 'تم حفظ الشارة.');
    }

    public function award(Request $r, User $person)
    {
        checkedAccess('award');
        $id = DB::table('badges')->where('id', $r->integer('badge_id'))->firstOrFail()->id;
        $key = ['badge_id' => $id, 'user_id' => $person->id];
        if ($r->action === 'remove') {
            DB::table('awards')->where($key)->delete();
        } else {
            DB::table('awards')->insertOrIgnore($key + ['created_at' => now()]);
        }
        recordAction('منح أو سحب شارة', $person->id, (string) $id);

        return back()->with('ok', 'تم تحديث شارات العضو.');
    }

    public function gallery(Request $r)
    {
        $r->validate(['action' => 'required|in:save,publish,save_publish', 'version' => 'required|string']);
        $edit = $r->action !== 'publish';
        $publish = $r->action !== 'save';
        if ($edit) {
            checkedAccess('content');
        }
        if ($publish) {
            checkedAccess('publishSite');
        }
        $r->validate([
            'photos' => 'nullable|array|max:10',
            'photos.*' => 'required|image|mimes:png,jpg,jpeg,webp|max:4096',
            'caption' => 'nullable|string|max:120',
            'remove' => 'nullable|array',
            'remove.*' => 'integer|min:0',
            'captions' => 'nullable|array',
            'captions.*' => 'nullable|string|max:120',
            'expected' => 'nullable|integer|min:0|max:10',
        ], ['photos.max' => 'اختار لحد 10 صور في المرة الواحدة.', 'photos.*.*' => 'كل صورة لازم تكون JPG أو PNG أو WebP لحد 4 MB.']);
        $files = $r->file('photos', []);
        ensureThat(! $r->filled('expected') || $r->integer('expected') === count($files), 'رفع الصور ما اكتملش. اختار الصور تاني.');
        $stored = [];
        try {
            DB::transaction(function () use ($r, $edit, $publish, $files, &$stored) {
                DB::table('settings')->whereIn('name', ['site', 'draft'])->lockForUpdate()->get();
                $live = setting('site', siteDefaults());
                $draft = setting('draft', $live);
                ensureThat(hash_equals(hash('sha256', json_encode([$live, $draft])), $r->version), 'المعرض اتعدّل. حدّث الصفحة وراجع آخر نسخة.');
                if ($edit) {
                    $photos = [];
                    $captions = [];
                    foreach ($draft['photos'] as $i => $path) {
                        if (in_array($i, $r->input('remove', []))) {
                            continue;
                        }
                        $photos[] = $path;
                        $caption = $r->input("captions.$i", $draft['photo_captions'][$path] ?? null);
                        if (filled($caption)) {
                            $captions[$path] = $caption;
                        }
                    }
                    foreach ($files as $file) {
                        $path = savePrivate($file, 'gallery');
                        $stored[] = $path;
                        ensureThat(Storage::disk('local')->size($path) === $file->getSize(), 'تعذّر رفع الصورة كاملة.');
                        $photos[] = $path;
                        if ($r->filled('caption')) {
                            $captions[$path] = $r->input('caption');
                        }
                    }
                    $draft['photos'] = $photos;
                    $draft['photo_captions'] = $captions;
                    $draft['gallery']['visible'] = $r->boolean('visible');
                    setSetting('draft', $draft);
                }
                if ($publish) {
                    // Publish only gallery assets and visibility; never unrelated edits to the landing page.
                    $live['photos'] = $draft['photos'];
                    $live['photo_captions'] = $draft['photo_captions'] ?? [];
                    $live['gallery']['visible'] = $draft['gallery']['visible'];
                    setSetting('site', $live);
                }
                recordAction($publish ? 'نشر معرض اللقاءات' : 'حفظ مسودة المعرض', 'gallery', (string) count($draft['photos']));
            });
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk('local')->delete($stored);
            }
            throw $e;
        }

        return redirect('/admin/gallery')->with('ok', $publish ? 'اتحدّث المعرض على الرئيسية.' : 'اتحفظت مسودة المعرض للمعاينة قبل النشر.');
    }

    public function content(Request $r)
    {
        if ($r->action === 'publish') {
            checkedAccess('publishSite');
            $draft = setting('draft');
            ensureThat($draft && hash_equals(hash('sha256', json_encode($draft)), (string) $r->version), 'راجع آخر نسخة قبل النشر.');
            setSetting('site', $draft);
            recordAction('نشر صفحة الزائر', 'site');

            return back()->with('ok', 'تم نشر التعديلات.');
        }
        checkedAccess('content');
        $r->validate(['cta' => 'required|string|max:50', 'sections' => 'required|array:intro,stats,gallery,features,join|required_array_keys:intro,stats,gallery,features,join', 'sections.*.title' => 'required|string|max:90', 'sections.*.body' => 'required|string|max:700', 'sections.*.order' => 'required|integer|min:1|max:50', 'cards' => 'required|array|size:4', 'cards.*.0' => 'required|string|max:60', 'cards.*.1' => 'required|string|max:280']);
        $site = setting('draft', setting('site', siteDefaults()));
        foreach (['intro', 'stats', 'gallery', 'features', 'join'] as $k) {
            $s = $r->input("sections.$k");
            $site[$k] = ['title' => $s['title'], 'body' => $s['body'], 'order' => (int) $s['order'], 'visible' => isset($s['visible'])];
        }
        $site['cta'] = $r->cta;
        $site['cards'] = $r->cards;
        setSetting('draft', $site);
        recordAction('تعديل صفحة الزائر', 'draft');

        return back()->with('ok', 'المسودة محفوظة. راجع المعاينة قبل النشر.');
    }

    public function preview($photo = null)
    {
        abort_unless(auth()->user()->allowed('content') || auth()->user()->allowed('publishSite'), 403);
        $site = setting('draft', setting('site', siteDefaults()));
        if ($photo) {
            abort_unless(in_array('gallery/' . $photo, $site['photos']), 404);

            return privateImage('gallery/' . $photo);
        }

        return view('welcome', AccountController::featured() + ['site' => $site, 'preview' => true, 'stats' => CommunityStats::totals()]);
    }

    public function news(Request $r)
    {
        abort_unless($r->user()->allowed('compose') || $r->user()->allowed('send') || $r->user()->allowed('broadcast'), 403);
        $d = $r->validate(['title' => 'required|string|max:120', 'body' => 'required|string|max:1800', 'city' => 'nullable|string|max:80', 'specialty' => 'nullable|integer|min:1', 'min' => 'nullable|integer|min:0|max:90', 'max' => 'nullable|integer|min:0|max:90', 'token' => 'required|uuid']);
        $filters = array_filter($r->only(['city', 'specialty', 'min', 'max']), fn($v) => $v !== null && $v !== '');
        $q = User::where('state', 'active');
        if (isset($filters['city'])) {
            $q->where('profile->city', $filters['city']);
        }
        if (isset($filters['specialty'])) {
            $q->whereJsonContains('profile->specialty', (int) $filters['specialty']);
        }
        foreach (['min' => '>=', 'max' => '<='] as $field => $op) {
            if (isset($filters[$field])) {
                $q->whereNotNull('profile->years')->where('profile->years', $op, (int) $filters[$field]);
            }
        }
        $ids = $q->pluck('id');
        if ($r->action !== 'send') {
            $pushMembers = DB::table('subscriptions')->whereIn('user_id', $ids)->distinct()->count('user_id');
            session(['campaign' => ['data' => $d, 'count' => $ids->count(), 'pushMembers' => $pushMembers]]);

            return back()->withInput();
        }
        checkedAccess($filters ? 'send' : 'broadcast');
        ensureThat($ids->isNotEmpty(), 'مفيش أعضاء بالفلاتر دي.');
        ensureThat(session('campaign.data') == $d && session('campaign.count') === $ids->count(), 'راجع العدد والإعلان قبل الإرسال.');
        DB::transaction(function () use ($ids, $d, $filters) {
            ensureThat(! DB::table('announcements')->where('token', $d['token'])->exists(), 'تم إرسال الإعلان بالفعل.');
            $id = DB::table('announcements')->insertGetId(['title' => $d['title'], 'body' => $d['body'], 'actor' => auth()->id(), 'filters' => json_encode($filters), 'token' => $d['token'], 'created_at' => now()]);
            foreach ($ids as $uid) {
                inform($uid, $d['title'], '/alerts', $d['body'], $id);
            }
            recordAction('إرسال إعلان', $id, (string) $ids->count());
        });
        session()->forget('campaign');

        return redirect('/admin/news')->with('ok', 'تم إرسال الإعلان.');
    }
}
