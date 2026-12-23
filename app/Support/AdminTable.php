<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AdminTable
{
    // All expressions come from this map. User input is passed as bound values.
    public static function apply($query, Request $r, string $page): array
    {
        $user = $r->user();
        $states = $kinds = [];
        $label = 'الحالة';
        $sorts = ['priority' => 'الافتراضي', 'newest' => 'الأحدث', 'oldest' => 'الأقدم'];
        $field = 'state';
        $number = 'id';
        switch ($page) {
            case 'companies':
                $states = Company::STATES;
                $search = "json_extract(coalesce(pending,published),'$.name') || ' ' || coalesce(json_extract(coalesce(pending,published),'$.city'),'') || ' ' || coalesce(json_extract(coalesce(pending,published),'$.specialties'),'') || ' ' || coalesce((select name from users where users.id=companies.user_id),'')";
                break;
            case 'opps':
                $review = $user->allowed('opps') || $user->allowed('publishOpp');
                $source = $review ? 'coalesce(pending,published)' : 'published';
                $query->select('opportunities.*')->selectSub(User::select('name')->whereColumn('users.id', 'opportunities.user_id'), 'owner_name');
                $search = "coalesce(json_extract($source,'$.title'),'') || ' ' || coalesce((select name from users where users.id=opportunities.user_id),'')";
                $states = ['published' => 'منشورة', 'closed' => 'مغلقة'];
                if ($review) {
                    $states = ['review' => 'بانتظار القرار', 'revise' => 'مطلوب تعديل', 'rejected' => 'مرفوضة'] + $states;
                } else {
                    $query->whereNotNull('published');
                }
                break;
            case 'events':
                $states = ['published' => 'منشورة', 'draft' => 'مسودة', 'cancelled' => 'ملغاة', 'upcoming' => 'قادمة', 'past' => 'انتهت'];
                $sorts += ['start' => 'تاريخ البداية', 'attendance' => 'الأكثر حضورًا'];
                $search = "title || ' ' || place";
                break;
            case 'terms':
                $kinds = config('mtc.categories');
                if ($user->allowed('suggestions')) {
                    $states['pending'] = 'مقترحة';
                }
                if ($user->allowed('terms')) {
                    $states += ['active' => 'معتمدة', 'archived' => 'مؤرشفة', 'rejected' => 'مرفوضة'];
                }
                $query->whereIn('state', array_keys($states));
                $search = "label || ' ' || coalesce(alias,'')";
                $sorts += ['name' => 'الاسم'];
                break;
            case 'reports':
                $states = ['open' => 'جديد', 'assigned' => 'قيد المراجعة', 'closed' => 'مغلق'];
                $kinds = ['profile' => 'بروفايل', 'interest' => 'رسالة اهتمام', 'connection' => 'طلب تواصل', 'opportunity' => 'فرصة'];
                $search = "kind || ' ' || target";
                $number = 'target';
                break;
            case 'deletion':
                $query->join('users', 'users.id', '=', 'reports.user_id')->select('reports.*', 'users.name as member_name', 'users.state as member_state', 'users.super', 'users.permissions');
                $states = ['suspended' => 'حساب موقوف', 'active' => 'حساب مقبول', 'draft' => 'مسودة', 'pending' => 'قيد المراجعة', 'revise' => 'مطلوب استكمال', 'rejected' => 'مرفوض'];
                $field = 'users.state';
                $number = 'user_id';
                $search = 'users.name';
                break;
            case 'access':
                $states = ['moderators' => 'المشرفون', 'regular' => 'الأعضاء'];
                $field = 'coalesce(json_array_length(permissions),0)';
                $label = 'الدور';
                $sorts += ['name' => 'الاسم'];
                $search = 'name';
                break;
            case 'news':
                $label = 'الجمهور';
                $states = ['all' => 'كل الأعضاء', 'selected' => 'فئة محددة'];
                $field = "case when filters in ('[]','{}') then 'all' else 'selected' end";
                $search = "title || ' ' || body";
                break;
            case 'badges':
                $field = '(select count(*) from awards where badge_id=badges.id)';
                $query->select('badges.*')->selectRaw("$field as awarded");
                $states = ['used' => 'ممنوحة', 'unused' => 'لم تُمنح'];
                $search = 'name';
                $sorts += ['name' => 'الاسم'];
                break;
            case 'audit':
                $label = 'الإجراء';
                $field = 'action';
                $states = DB::table('audit')->distinct()->orderBy('action')->pluck('action', 'action')->all();
                $search = "action || ' ' || coalesce(subject,'') || ' ' || coalesce(detail,'')";
                $number = 'actor';
                break;
            default: return [];
        }
        $filters = $r->validate([
            'q' => 'nullable|string|max:100',
            'state' => ['nullable', 'string', Rule::in(array_keys($states))],
            'kind' => ['nullable', 'string', Rule::in(array_keys($kinds))],
            'sort' => ['nullable', 'string', Rule::in(array_keys($sorts))],
        ]);
        $state = $filters['state'] ?? ($page === 'companies' && $r->boolean('pending') ? 'pending' : null);
        if ($state) {
            if ($page === 'opps' && $state === 'review') {
                $query->whereNotNull('pending')->whereNull('note')->where('state', '!=', 'closed');
            } elseif ($page === 'events' && in_array($state, ['upcoming', 'past'], true)) {
                $query->where('state', 'published')->where($state === 'past' ? 'ends' : 'starts', $state === 'past' ? '<' : '>=', now());
            } elseif (in_array($page, ['access', 'badges'], true)) {
                $query->whereRaw($field.(in_array($state, ['moderators', 'used'], true) ? ' > 0' : ' = 0'));
            } else {
                $query->whereRaw("$field = ?", [$state]);
            }
        }
        if ($r->filled('kind')) {
            $query->where('kind', $filters['kind']);
        }
        $id = $page === 'deletion' ? 'reports.id' : 'id';
        if ($r->filled('q')) {
            $term = MemberSearch::fold($filters['q']);
            DB::connection()->getPdo()->sqliteCreateFunction('mtc_fold', MemberSearch::fold(...), 1);
            $query->where(function ($sub) use ($term, $search, $number, $id) {
                $sub->whereRaw("instr(mtc_fold($search), ?) > 0", [$term]);
                if (preg_match('/^#?([0-9]+)$/D', $term, $matches)) {
                    $sub->orWhere($id, $matches[1]);
                    if ($number !== 'id') {
                        $sub->orWhere($number, $matches[1]);
                    }
                }
            });
        }
        match ($filters['sort'] ?? 'priority') {
            'name' => $query->reorder($page === 'terms' ? 'label' : 'name'),
            'start' => $query->reorder('starts'),
            'attendance' => $query->reorder('confirmed_count', 'desc'),
            'newest' => $query->reorder($id, 'desc'),
            'oldest' => $query->reorder($id),
            default => null,
        };

        return compact('states','state','kinds','label','sorts');
    }
}
