<?php

namespace App\Http\Controllers;

use App\Models\{
    Company,
    ProfileDraft,
    User
};
use App\Support\{
    CommunityStats,
    MemberProfile,
    MemberSearch
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DirectoryController extends Controller
{
    private function cards($people, $terms, ?Request $filters = null, ?MemberSearch $search = null): array
    {
        $ids = $people->pluck('id');
        $badges = DB::table('awards')->join('badges', 'awards.badge_id', '=', 'badges.id')
            ->whereIn('awards.user_id', $ids)->get(['awards.user_id', 'badges.*'])->groupBy('user_id');
        $skills = $terms->get('skill', collect())->pluck('label', 'id');
        $items = DB::table('listings')->whereIn('user_id', $ids)->where('active', true)->where('private', false);
        if ($filters) {
            foreach (['side', 'kind', 'payment'] as $key) {
                if ($filters->filled($key)) {
                    $items->where($key, $filters->input($key));
                }
            }
        }
        if ($search) {
            $skills = $skills->sortByDesc(fn ($label) => $search->score($label));
        }
        $items = $items->orderBy('id')->get()->groupBy('user_id')->map(function ($rows) use ($search) {
            return $rows->sortByDesc(fn ($row) => $search?->score($row->kind.' '.$row->description) ?? 0)
                ->unique('side')->values();
        });

        return compact('badges', 'skills', 'items');
    }

    public function home(Request $r)
    {
        $u = $r->user();
        $people = User::visible($u)->latest('joined_at')->latest('id')->limit(6)->get();
        $opps = OpportunitiesController::withAuthor(OpportunitiesController::visible($u))->latest('published_at')->limit(4)->get();
        $events = EventsController::withAttendance()->where('state', 'published')->where('ends', '>', now())->orderBy('starts')->limit(3)->get();
        $requests = DB::table('connections')->where(['recipient' => $u->id, 'state' => 'pending'])->whereIn('sender', User::visible($u)->select('id'))->latest('id')->limit(4)->get();

        $cards = $this->cards($people, listingTerms());
        $senders = User::whereIn('id', $requests->pluck('sender'))->pluck('name', 'id');
        $rsvps = DB::table('rsvps')->where('user_id', $u->id)->whereIn('event_id', $events->pluck('id'))->pluck('state', 'event_id');

        $site = setting('site', siteDefaults());
        $stats = CommunityStats::totals();

        return response()->view('welcome', compact('people', 'opps', 'events', 'requests', 'cards', 'rsvps', 'senders', 'site', 'stats'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $r, User $person)
    {
        $viewer = $r->user();
        abort_unless($viewer->sees($person), 404);
        $memberPreview = $viewer->is($person) && $r->boolean('preview');
        $own = $viewer->is($person) && ! $memberPreview;
        $items = DB::table('listings')->where('user_id', $person->id)->when(! $own, fn ($q) => $q->where('active', true)->where('private', false))->orderBy('id')->get();
        $link = $viewer->connection($person);
        $retry = ! $link && ! $person->is($viewer) ? SocialController::retryAt($viewer, $person) : null;

        $attended = DB::table('rsvps')->join('events', 'events.id', '=', 'rsvps.event_id')
            ->where('rsvps.user_id', $person->id)->where('rsvps.state', 'confirmed')
            ->where('events.state', 'published')->where('events.ends', '<=', now())
            ->orderByDesc('events.starts')->orderByDesc('events.id')
            ->get(['events.id', 'events.title', 'events.place', 'events.starts', 'events.cover']);

        $terms = DB::table('terms')->where('state', 'active')->pluck('label', 'id');
        $works = PortfolioController::visible($person, $own, $link?->state === 'accepted')->get();
        $network = MemberProfile::network($viewer, $person, $memberPreview);
        // Only the approved snapshot belongs on the profile, including the owner's preview.
        $pages = $r->only(['opportunities_page', 'companies_page', 'connections_page']);
        if ($memberPreview) {
            $pages['preview'] = 1;
        }
        $network?->appends($pages);
        $columns = ['id', 'published', 'published_at'];
        $opportunities = OpportunitiesController::visible($viewer)->where('user_id', $person->id)->whereNotNull('published')
            ->latest('published_at')->latest('id')->paginate(4, $columns, 'opportunities_page')
            ->appends($pages)->fragment('member-opportunities');
        $companies = Company::listed($viewer)->where('user_id', $person->id)
            ->latest('published_at')->latest('id')->paginate(4, $columns, 'companies_page')
            ->appends($pages)->fragment('member-companies');

        $cvChanged = false;
        if ($own && ($draft = ProfileDraft::find($person->id))) {
            $cvChanged = ($draft->payload['profile']['cv'] ?? null) !== $person->p('cv', null);
        }

        return view('people.show', compact('cvChanged', 'attended', 'person', 'link', 'retry', 'items', 'terms', 'works', 'own', 'memberPreview', 'network', 'opportunities', 'companies'));
    }

    public function file(Request $r, User $person, string $slot)
    {
        $v = $r->user();
        abort_unless(in_array($slot, ['picture', 'cover', 'cv']), 404);
        if (! $v->is($person)) {
            $review = $v->allowed('review') && $person->state === 'pending' && $slot !== 'cv';
            $thumbnail = $slot === 'picture' && $r->query('size') === 'avatar' && $v->canBrowse()
                && $v->state !== 'active' && User::visible($v)->whereKey($person->id)->exists();
            abort_unless($review || $thumbnail || $v->sees($person), 404);
            if ($slot === 'cv') {
                abort_unless($v->allowsAudience($person, $person->p('cv_access')), 404);
            }
        }

        $path = $person->p($slot, null);

        return $slot === 'cv' ? privateFile($path, $r->boolean('download'))
            : privateImage($path, $slot === 'picture' && $r->query('size') === 'avatar');
    }

    public function search(Request $r)
    {
        $terms = listingTerms();
        $r->validate(['q' => 'nullable|string|max:100', 'city' => 'nullable|string|max:90', 'min' => 'nullable|integer|min:0', 'max' => 'nullable|integer|min:0', 'side' => 'nullable|in:offer,need', 'kind' => 'nullable|string|max:80', 'payment' => 'nullable|string|max:30']);
        $r->validate(array_fill_keys(array_keys(config('mtc.categories')), 'nullable|integer|min:1'));
        $q = User::visible($r->user());
        foreach (config('mtc.categories') as $key => $label) {
            if ($r->filled($key)) {
                $q->whereJsonContains('profile->'.$key, $r->integer($key));
            }
        }
        if ($r->filled('min')) {
            $q->where('profile->years', '>=', $r->integer('min'));
        }
        if ($r->filled('max')) {
            $q->where('profile->years', '<=', $r->integer('max'))->whereNotNull('profile->years');
        }
        $ls = DB::table('listings')->where('active', true)->where('private', false)->select('user_id');
        foreach (['side', 'kind', 'payment'] as $field) {
            if ($r->filled($field)) {
                $ls->where($field, $r->$field);
            }
        }
        if ($r->anyFilled(['side', 'kind', 'payment'])) {
            $q->whereIn('id', $ls);
        }
        $search = new MemberSearch($r->input('q'));
        $candidates = $search->filter($q, $ls, $terms, $r->input('city'));
        $people = $q->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();
        $suggestions = $people->total() === 0 && $r->filled('q') ? $search->suggestions($candidates, $terms) : [];
        $cards = $this->cards($people, $terms, $r, $search);
        $filters = [];
        foreach (config('mtc.categories') as $key => $title) {
            if ($r->filled($key)) {
                $filters[$key] = $terms->get($key, collect())->firstWhere('id', $r->integer($key))?->label ?? $title;
            }
        }
        foreach (['city' => 'المدينة', 'min' => 'الخبرة من', 'max' => 'الخبرة إلى'] as $key => $title) {
            if ($r->filled($key)) {
                $filters[$key] = $title.' '.$r->input($key);
            }
        }
        foreach (['kind' => config('mtc.kind_labels'), 'side' => ['offer' => 'بيقدّم', 'need' => 'بيدوّر على'], 'payment' => config('mtc.payments')] as $key => $options) {
            if ($r->filled($key)) {
                $filters[$key] = $options[$r->input($key)] ?? $r->input($key);
            }
        }

        return view('people.index', compact('people', 'terms', 'cards', 'filters', 'suggestions'));
    }

    public function suggest(Request $r)
    {
        $r->validate(['kind' => ['required', Rule::in(array_keys(config('mtc.categories')))], 'label' => 'required|string|max:80']);
        $exists = DB::table('terms')->where(['kind' => $r->kind, 'label' => $r->label])->exists();
        ensureThat(! $exists, 'الاقتراح موجود بالفعل أو تحت المراجعة.');
        DB::table('terms')->insert(['kind' => $r->kind, 'label' => $r->label, 'author' => auth()->id(), 'created_at' => now()]);

        return back()->with('ok', 'وصل اقتراحك للمراجعة.');
    }
}
