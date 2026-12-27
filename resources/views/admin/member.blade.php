@extends('admin.shell')
@section('title','مراجعة عضو')
@section('content')
<div class="narrow stack"><a href="{{isset($nav['members'])?'/admin/members':'/admin/reports'}}">رجوع للقائمة</a>
@php
    $canSeePhotos = ($me->allowed('review') && $person->state==='pending') || ($me->super && $canOpen);
    $badges = $person->badges();
@endphp
<section class="panel stack">
    <div class="spread">
        <div class="line">
            @if($canSeePhotos) @include('partials.avatar') @endif
            <div>
                <h1><bdi>{{$person->name}}</bdi></h1>
                <div class="muted"><bdi dir="ltr">#{{$person->id}}</bdi> · <bdi>{{$person->p('role') ?: 'المسمى الوظيفي غير مسجّل'}}</bdi>
                    @if($person->p('city')) · <bdi>{{$person->p('city')}}</bdi> @endif
                </div>
            </div>
        </div>
        <span class="tag state-{{$person->state}}">{{$person->state==='draft' ? (!empty($hasDraft) ? 'حفظ مسودة' : 'سجّل فقط') : stateLabel($person->state)}}</span>
    </div>
    <div class="spread">
        @include('admin.last-visit')
        @if($canOpen)<a href="/people/{{$person->id}}">فتح البروفايل {{mtcIcon('arrow-left')}}</a>@endif
    </div>
    @if($badges->isNotEmpty())
        <div class="chips">@foreach($badges as $badge)@include('partials.badge')@endforeach</div>
    @endif
    @if($person->review_note)<p class="notice">{{$person->review_note}}</p>@endif
</section>
@if($me->super)
    @include('admin.member-account')
@endif
<section class="panel stack">
    <h2>{{mtcIcon('briefcase-business')}} البروفايل المهني</h2>
    @if($canSeePhotos && $person->p('cover'))
        <img class="eventcover" src="/files/{{$person->id}}/cover?v={{imageVersion($person->p('cover'))}}" alt="غلاف البروفايل">
    @endif
    <p class="copy" dir="auto">{{$person->p('bio') ?: 'مفيش نبذة مسجّلة.'}}</p>
    @if($me->super)
        <div class="grid two">
            <div><small class="muted">الخبرة</small><div>{{is_numeric($person->p('years')) ? \App\Support\MemberProfile::years($person->p('years')) : 'غير مسجّلة'}}</div></div>
            <div><small class="muted">الوقت المناسب للتعاون</small><div><bdi>{{$person->p('time') ?: 'غير محدد'}}</bdi></div></div>
        </div>
    @endif
    @foreach(['skill'=>'المهارات','specialty'=>'التخصصات','field'=>'المجالات','industry'=>'القطاعات'] as $k=>$label)
        @if($person->p($k,[]))
            <div class="chips"><b>{{$label}}</b>@foreach($person->p($k,[]) as $id)<span class="tag">{{$terms[$id]??''}}</span>@endforeach</div>
        @endif
    @endforeach
    @foreach($items as $i)
        <div class="box">
            <div class="spread"><b>{{$i->side==='offer'?'أقدر أقدم':'بدور على'}} · {{config('mtc.kind_labels')[$i->kind]??$i->kind}} {{payName($i->payment)}}</b>
                @unless($i->active)<span class="tag gray">متوقف</span>@endunless
            </div>
            <p class="copy" dir="auto">{{$i->description}}</p>
        </div>
    @endforeach
    @if($me->super)
        <div class="spread">
            <b>السيرة الذاتية</b>
            @if(!$person->p('cv'))<small class="muted">غير مرفقة</small>
            @elseif($canOpenCv)<a target="_blank" rel="noopener" href="/files/{{$person->id}}/cv?v={{imageVersion($person->p('cv'))}}">عرض السيرة الذاتية</a>
            @else<small class="muted">مرفقة · {{audienceName($person->p('cv_access'))}}</small>@endif
        </div>
        @if($links->isNotEmpty())
            <h3>روابط التواصل</h3>
            @foreach($links as $link)
                <a class="line" href="{{$link['url']}}" target="_blank" rel="noopener noreferrer">{{mtcIcon('link')}} <bdi>{{$link['label'] ?: 'رابط'}} · {{$link['url']}}</bdi></a>
            @endforeach
        @endif
        @if($works->isNotEmpty())
            <h3>نماذج الأعمال</h3>
            @foreach($works as $entry)
                <a target="_blank" rel="noopener noreferrer" href="{{$entry->url ?: '/people/'.$person->id.'/work/'.$entry->id.'?v='.imageVersion($entry->image)}}"><bdi>{{$entry->title}}</bdi></a>
            @endforeach
        @endif
        @if($opportunities->isNotEmpty())
            <h3>الفرص المنشورة</h3>
            @foreach($opportunities as $entry)
                <a href="/opportunities/{{$entry->id}}"><bdi>{{json_decode($entry->published,true)['title']}}</bdi></a>
            @endforeach
        @endif
        @if($companies->isNotEmpty())
            <h3>الشركات المضافة</h3>
            @foreach($companies as $entry)
                <a href="/companies/{{$entry->id}}"><bdi>{{$entry->published['name']}}</bdi></a>
            @endforeach
        @endif
    @endif
</section>
@if(!$person->super&&!$person->is($me)&&($me->super||!$person->permissions))
@if(($person->state==='pending'&&($me->allowed('accept')||$me->allowed('reject')))||(in_array($person->state,['active','suspended'])&&$me->allowed('suspend')))
<form method="post" class="panel stack">@csrf<label>رسالة للعضو مطلوبة عند الرفض أو طلب استكمال أو الإيقاف<textarea name="note" maxlength="500">{{old('note')}}</textarea></label><div class="row">
@if($person->state==='pending')
<input type="hidden" name="revision" value="{{\App\Http\Controllers\ProfileController::pendingRevision($person)}}">
@if($me->allowed('accept'))<button name="action" value="active">قبول العضوية</button>@endif
@if($me->allowed('reject'))<button name="action" value="revise" class="outline">طلب استكمال</button><button class="danger" name="action" value="rejected">رفض</button>@endif
@elseif($person->state==='active')<button name="action" class="danger" value="suspended" data-confirm="الإيقاف هينهي الاتصالات ويلغي تسجيلات الحضور. متأكد؟">إيقاف العضو</button>
@else<button name="action" value="restore">إعادة التفعيل</button>@endif
</div></form>@endif @endif
@if($me->allowed('award')&&$person->state==='active')
<section class="panel stack"><h2>شارات العضو</h2>
@php($has=$badges->pluck('id'))
<div class="data-frame"><table class="data-grid"><thead><tr><th>الشارة</th><th>الإجراء</th></tr></thead><tbody>
@forelse(DB::table('badges')->get() as $badge)
<tr><td>@include('partials.badge')</td><td><form action="/admin/award/{{$person->id}}" method="post" class="spread">@csrf<input name="badge_id" type="hidden" value="{{$badge->id}}">
@if($has->contains($badge->id))<button name="action" class="outline" value="remove">سحب الشارة</button>@else<button name="action" value="give">منح الشارة</button>@endif</form></td></tr>
@empty<tr><td colspan="2">لسه مفيش شارات مضافة.</td></tr>@endforelse</tbody></table></div></section>@endif
</div>
@endsection
