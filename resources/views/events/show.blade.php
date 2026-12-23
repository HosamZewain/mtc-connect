@extends('layout')
@section('title',$event->title)
@push('head')
<link rel="stylesheet" href="/assets/event-page.css?v=2">
<script defer src="/assets/event-page.js?v=1"></script>
@endpush
@section('content')
<div class="event-layout">
<div class="stack">
<a class="textlink" href="/events">{{mtcIcon('arrow-right')}} كل المناسبات</a>
@if($me->allowed('editEvent')||$me->allowed('publishEvent')||$me->allowed('rsvp')||$me->allowed('cancelEvent'))
<div class="panel spread"><a href="/admin/events">إدارة المناسبات</a><span class="tag">{{stateLabel($event->state)}}</span>
@if($me->super && $event->state==='published')
<a class="btn soft" href="/admin/events/{{$event->id}}/attendance">{{mtcIcon('users')}} قائمة الحضور وتنزيل Excel</a>
@endif
@if($event->state!=='cancelled')
@if($me->allowed('editEvent')&&($event->state==='draft'||$me->allowed('publishEvent')))<a href="/admin/events/edit/{{$event->id}}">تعديل</a>@endif
@if($me->allowed('publishEvent')&&$event->state==='draft')<form action="/admin/events/{{$event->id}}/decide" method="post">@csrf<button name="action" value="publish">نشر للأعضاء</button></form>@endif
@if($me->allowed('cancelEvent'))<form method="post" action="/admin/events/{{$event->id}}/decide" data-confirm="إلغاء المناسبة وإبلاغ المسجلين؟">@csrf<button class="plain danger" name="action" value="cancel">إلغاء المناسبة</button></form>@endif
@endif</div>@endif
<section class="panel stack">
@if($event->cover)<img src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}" alt="غلاف {{$event->title}}" class="eventcover full-cover">@endif
<h1>{{$event->title}}</h1><div class="line">{{mtcIcon('calendar-days')}} {{startsOn($event->starts)}} — {{substr($event->starts,0,10)===substr($event->ends,0,10)?\Carbon\Carbon::parse($event->ends)->locale('ar')->translatedFormat('g:i A'):startsOn($event->ends)}} بتوقيت القاهرة</div>
<div class="line">{{mtcIcon('map-pin')}} {{$event->place}}</div>
@if($event->state==='published')
@include('partials.share-item',['type'=>'event','id'=>$event->id,'shareLabel'=>'شارك المناسبة'])
@if(now()->lt($event->starts))
<form action="/events/{{$event->id}}/rsvp" method="post" class="highlight stack">@csrf
@php
    $answer=$mine?->state;
    $full=$event->capacity && $confirmedCount>=$event->capacity;
    $wait=$position || ($full && $answer!=='confirmed');
@endphp
<h2>هتحضر اللقاء؟</h2>
<p>لو أكدت حضورك، اسمك هيظهر للأعضاء المقبولين. باقي الردود خاصة.</p>
<small class="muted">عند تأكيد الحضور، يقدر مدير المنصة يعرض وينزّل اسمك وإيميل التواصل أو إيميل الحساب والمسمى الوظيفي ورقم WhatsApp المسجّل لتنظيم اللقاء.</small>
@if($position)<strong>ترتيبك في الانتظار · {{$position}}</strong>
@elseif($wait)<p>العدد اكتمل. لو انضمّيت للانتظار، هيتأكد مكانك تلقائيًا لما ييجي دورك.</p>@endif
<div class="rsvp-choices">
@foreach([[$wait?'wait':'join',$wait?'waiting':'confirmed',$wait?'انضم للانتظار':'هحضر'],['maybe','maybe','يمكن أحضر'],['declined','declined','مش هحضر']] as [$action,$state,$label])
<button type="submit" name="action" value="{{$action}}" aria-pressed="{{$answer===$state?'true':'false'}}" class="answer-{{$state}}">{{mtcIcon(['confirmed'=>'circle-check','waiting'=>'clock-3','maybe'=>'circle-help','declined'=>'x'][$state])}}<span>{{$label}}</span></button>
@endforeach
</div>
@if($mine)<div class="spread"><small>ردك الحالي · <b>{{['confirmed'=>'هحضر','waiting'=>'في الانتظار','maybe'=>'يمكن أحضر','declined'=>'مش هحضر'][$answer]??stateLabel($answer)}}</b> · تقدر تغيّره لحد بداية اللقاء.</small><button name="action" value="leave" class="plain">مسح الرد</button></div>@endif
</form>
@else<p>انتهى التسجيل في المناسبة.</p>@endif
@endif
<div class="stack compact"><h2>تفاصيل اللقاء</h2><p class="copy" dir="auto">{{$event->description}}</p></div>
</section>
</div>
<aside class="stack event-side" aria-label="حضور المناسبة">
@if($me->state!=='active')
<div class="panel line">{{mtcIcon('user-check')}} أكّدوا الحضور · {{number_format($confirmedCount)}}</div>
@else
@foreach(['attending'=>$attendees,'queue'=>$waiting] as $key=>$list)
@continue(!$list || ($key==='queue' && !$list->total()))
<details class="panel event-roster" id="event-{{$key}}" open>
<summary>{{mtcIcon($key==='attending'?'user-check':'clock-3')}} {{$key==='attending'?'أكّدوا الحضور':'الانتظار'}}
<span class="tag mint">{{number_format($key==='attending'?$confirmedCount:$list->total())}}</span>{{mtcIcon('chevron-down')}}</summary>
@if($key==='attending' && ($confirmedCount>8 || request()->filled('attendee')))
<form class="row" action="/events/{{$event->id}}#event-attending">
<input name="attendee" value="{{request('attendee')}}" type="search" aria-label="بحث في الحضور" maxlength="90" placeholder="ابحث بالاسم">
<button class="soft" aria-label="بحث">{{mtcIcon('search')}}</button>
@if(request()->filled('attendee'))<a href="/events/{{$event->id}}#event-attending">عرض الكل</a>@endif
</form>
@endif
@forelse($list as $attendee)
<div class="event-name">
@if($profile=$profiles->get($attendee->id))
<a class="event-person" href="/people/{{$profile->id}}">@include('partials.avatar',['person'=>$profile])<bdi>{{$profile->name}}</bdi></a>
@else
<div class="event-person"><span class="avatar" aria-hidden="true">{{mb_substr($attendee->name,0,1)}}</span><bdi>{{$attendee->name}}</bdi></div>
@endif
@if($me->allowed('rsvp')&&now()->lt($event->starts))
<form action="/events/{{$event->id}}/rsvp" method="post" data-confirm="إلغاء مشاركة {{$attendee->name}}؟">@csrf
<input type="hidden" name="remove" value="{{$attendee->id}}"><button name="action" class="plain danger" value="leave" aria-label="إزالة {{$attendee->name}}">إزالة</button></form>
@endif
</div>
@empty
<p class="muted">{{$confirmedCount?'مفيش أسماء مطابقة.':'لسه مفيش تأكيدات.'}}</p>
@endforelse
@include('partials.pages',['paginator'=>$list])
</details>
@endforeach
@endif
</aside>
</div>
@endsection
