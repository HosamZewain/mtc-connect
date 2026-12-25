@php
    use App\Support\Membership;
    $automatic = Membership::automatic();
    $actions = collect(Membership::ACTIONS)->filter(fn($spec)=>$u->allowed($spec[1]));
    $eligible = $rows->getCollection()->filter(fn($person)=>Membership::manageable($u,$person) && $actions->contains(fn($spec)=>$person->state===$spec[0]));
    $bulk = $actions->isNotEmpty();
@endphp
@if($u->super)
@push("actions")
<button type="button" class="" data-dialog="admission">{{mtcIcon("shield-check")}} قبول العضويات</button>
@endpush
@component('admin.slot',['id'=>'admission','heading'=>'قبول العضويات'])
<form class="panel admission" action="/admin/members/mode" method="post" data-confirm="تغيير طريقة قبول الطلبات الجديدة؟ الطلبات الحالية هتفضل زي ما هي.">
    @csrf
    <div class="admission-copy">
        <h3>{{mtcIcon('shield-check')}} قبول العضويات <span class="tag {{$automatic?'mint':'gray'}}">{{$automatic?'تلقائي':'يدوي'}}</span></h3>
        <p>القبول التلقائي بيفعّل العضوية عند أول نشر لبروفايل مكتمل. الطلبات المعلّقة واللي رجعت للاستكمال بتفضل للمراجعة.</p>
    </div>
    <div class="admission-choice">
        <select name="mode" aria-label="طريقة قبول العضويات">
            <option value="manual" @selected(!$automatic)>موافقة الإدارة</option>
            <option value="automatic" @selected($automatic)>قبول تلقائي</option>
        </select>
        <button>حفظ</button>
    </div>
</form>
@endcomponent

@endif
<section class="panel members-list" aria-label="جدول العضويات">
    <form class="member-filters" method="get" action="/admin/members">
        <label>البحث<input type="search" name="q" value="{{request('q')}}" maxlength="100" placeholder="اسم، مسمى، مدينة أو رقم العضو"></label>
        <label>حالة العضوية<select name="state">
            <option value="">كل الحالات</option>
            @foreach($states as $state)
            <option @selected(request('state')===$state) value="{{$state}}">{{$state==='draft'?'لم يرسل البروفايل':stateLabel($state)}}</option>
            @if($state==='active' && $u->super)
            <option value="visible" @selected(request('state')==='visible')>منشور في الدليل</option>
            <option value="hidden" @selected(request('state')==='hidden')>مقبول ومخفي</option>
            @endif
            @if($state==='draft')
            <option value="registered" @selected(request('state')==='registered')>سجّل فقط</option>
            <option value="saved" @selected(request('state')==='saved')>حفظ مسودة</option>
            @endif
            @endforeach
        </select></label>
        <label>الترتيب<select name="sort">
            @foreach(['priority'=>'المعلّقة أولًا','newest'=>'الأحدث تسجيلًا','oldest'=>'الأقدم تسجيلًا','visit'=>'آخر زيارة','name'=>'الاسم'] as $key=>$label)
            <option value="{{$key}}" @selected(request('sort','priority')===$key)>{{$label}}</option>
            @endforeach
        </select></label>
        <button>{{mtcIcon('search')}} بحث</button>
        @if(request()->filled('q') || request()->filled('state') || request('sort','priority')!=='priority')
            <a href="/admin/members">مسح الفلاتر</a>
        @endif
    </form>
    @if($rows->count())
    <form action="/admin/members/bulk" method="post" id="member-bulk">
        @csrf
        @if($bulk)
        <div class="bulk-tools">
            <div class="bulk-row">
                <select required @disabled($eligible->isEmpty()) name="action" aria-label="الإجراء الجماعي">
                    <option value="">إجراء جماعي</option>
                    @foreach($actions as $value=>[$from,$permission,$label])
                    <option value="{{$value}}" data-from="{{$from}}" @disabled(!$eligible->contains('state',$from))>{{$label}}</option>
                    @endforeach
                </select>
                <span role="status" class="selection-count">لم يتم تحديد أعضاء</span>
                <button type="button" class="plain" data-clear hidden>إلغاء التحديد</button>
                <button type="submit" class="soft" @disabled($eligible->isEmpty())>{{mtcIcon('circle-check')}} تطبيق</button>
            </div>
            <small class="bulk-hint">@if($eligible->isNotEmpty())اختار أعضاء بنفس الحالة من الصفحة الحالية.@elseif($rows->getCollection()->contains('state','draft'))القبول متاح بعد استكمال البروفايل وإرساله. «سجّل فقط» يعني مفيش أي خطوة محفوظة في البروفايل.@else مفيش عضويات متاح تعديلها في الصفحة دي.@endif</small>
            @if($eligible->isNotEmpty())
            <label class="bulk-reason">سبب القرار · هيوصل لكل عضو محدد
                <textarea name="note" maxlength="500" rows="2"></textarea>
            </label>
            <label class="check bulk-warning"><input type="checkbox" name="confirm" value="1">أؤكد إيقاف العضويات المحددة وإنهاء اتصالاتهم وإلغاء تسجيلات الحضور.</label>
            @endif
        </div>
        @endif
        <table class="members-table" aria-label="الأعضاء">
            <thead><tr>
                @if($bulk)<th scope="col" class="pick"><input type="checkbox" data-all aria-label="تحديد كل الأعضاء المتاحين في الصفحة" hidden></th>@endif
                <th scope="col">العضو</th>
                @if($u->super)
                    <th scope="col" class="member-phone">رقم الموبايل</th>
                    <th scope="col" class="member-years">سنوات الخبرة</th>
                    <th scope="col" class="member-views">مشاهدات البروفايل</th>
                @endif
                <th scope="col" class="member-state">الحالة</th>
                <th scope="col" class="member-visit">آخر زيارة</th>
                <th scope="col">التفاصيل</th>
            </tr></thead>
            <tbody>
            @foreach($rows as $person)
            <tr>
                @if($bulk)
                <td class="pick">
                    @if($eligible->has($loop->index))
                    <input type="checkbox" name="members[{{$person->id}}]" value="{{Membership::revision($person)}}" data-state="{{$person->state}}" aria-label="تحديد {{$person->name}}">
                    @endif
                </td>
                @endif
                <td class="member-data">
                    <a href="/admin/members/{{$person->id}}"><bdi>{{$person->name}}</bdi></a>
                    <small dir="ltr">#{{$person->id}}</small>
                    @if($person->p('role') || $person->p('city'))
                    <div class="member-desc">@if($person->p('role'))<bdi>{{$person->p('role')}}</bdi>@endif
                        @if($person->p('city'))<span>{{mtcIcon('map-pin')}}<bdi>{{$person->p('city')}}</bdi></span>@endif
                    </div>
                    @endif
                </td>
                @if($u->super)
                    @php
                        $number = $person->whatsapp;
                        $mobile = internationalPhone($number, mobileOnly: true);
                        $years = $person->p('years');
                    @endphp
                    <td class="member-phone">
                        <span class="member-label">رقم الموبايل</span>
                        @if($mobile)
                            <a href="tel:{{$mobile}}"><bdi dir="ltr">{{$mobile}}</bdi></a>
                        @elseif(filled($number))
                            <bdi dir="ltr">{{$number}}</bdi> <small class="field-error">غير صالح</small>
                        @else
                            <span class="muted">غير مسجّل</span>
                        @endif
                    </td>
                    <td class="member-years">
                        <span class="member-label">سنوات الخبرة</span>
                        @if(is_numeric($years))
                            {{(int)$years === 0 ? 'أقل من سنة' : (int)$years}}
                        @else
                            <span class="muted">غير مسجّلة</span>
                        @endif
                    </td>
                    <td class="member-views">
                        <span class="member-label">المشاهدات</span>
                        <span class="view-total">{{mtcIcon('eye')}} <bdi dir="ltr">{{number_format($person->profile_views ?? 0)}}</bdi></span>
                    </td>
                @endif
                <td class="member-state"><span class="tag state-{{$person->state}}">{{$person->state==='draft'?($person->saved_draft?'حفظ مسودة':'سجّل فقط'):stateLabel($person->state)}}</span></td>
                <td class="member-visit"><span>آخر زيارة</span>
                    @if($person->last_visit_at)
                    <time datetime="{{$person->last_visit_at->toIso8601String()}}" title="بتوقيت القاهرة">{{startsOn($person->last_visit_at)}}</time>
                    @else غير مسجلة @endif
                </td>
                <td class="member-open"><a class="btn soft" href="/admin/members/{{$person->id}}" aria-label="مراجعة {{$person->name}}">{{mtcIcon('eye')}} عرض</a></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </form>
    @else
    <div class="empty">مفيش أعضاء مطابقين للبحث. <a href="/admin/members">عرض كل الأعضاء</a></div>
    @endif
</section>
