@extends('layout')
@section('title',$event->title)
@push('head')
<link rel="stylesheet" href="/assets/event-page.css?v=7">
<script defer src="/assets/event-page.js?v=2"></script>
@endpush
@section('content')
@php
    $past = now()->gte($event->ends);
    $hasRoster = ! $past || ($me && $counts->sum() > 0);
@endphp
<div class="event-layout {{ $hasRoster ? '' : 'event-archive' }}">
<div class="stack">
<a class="textlink" href="/events">{{mtcIcon('arrow-right')}} كل المناسبات</a>
@if($me && ($me->allowed('editEvent')||$me->allowed('publishEvent')||$me->allowed('rsvp')||$me->allowed('cancelEvent')))
<div class="panel spread"><a href="/admin/events">إدارة المناسبات</a><span class="tag">{{stateLabel($event->state)}}</span>
@if($me->super && $event->state==='published')
<a class="btn soft" href="/admin/events/{{$event->id}}/attendance">{{mtcIcon('users')}} قائمة الحضور وتنزيل Excel</a>
@endif
@if($event->state!=='cancelled')
@if($me->allowed('editEvent')&&($event->state==='draft'||$me->allowed('publishEvent')))<a href="/admin/events/edit/{{$event->id}}">تعديل</a>@endif
@if($me->allowed('publishEvent')&&$event->state==='draft')<form action="/admin/events/{{$event->id}}/decide" method="post">@csrf<button name="action" value="publish">{{ $past ? 'نشر كلقاء سابق' : 'نشر للجميع' }}</button></form>@endif
@if($me->allowed('cancelEvent'))<form method="post" action="/admin/events/{{$event->id}}/decide" data-confirm="إلغاء المناسبة وإبلاغ المسجلين؟">@csrf<button class="plain danger" name="action" value="cancel">إلغاء المناسبة</button></form>@endif
@endif</div>@endif
<section class="panel stack">
@if($event->cover)<img src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}" alt="غلاف {{$event->title}}" class="eventcover full-cover">
@elseif(!empty($event->photos))
<img src="/{{ $event->photos[0] }}" alt="غلاف {{ $event->title }}" class="eventcover full-cover">
@endif
<h1>{{$event->title}}</h1><div class="line">{{mtcIcon('calendar-days')}} {{startsOn($event->starts)}} — {{substr($event->starts,0,10)===substr($event->ends,0,10)?\Carbon\Carbon::parse($event->ends)->locale('ar')->translatedFormat('g:i A'):startsOn($event->ends)}} بتوقيت القاهرة</div>
@include('partials.event-place')
@if($past || $event->state==='published')
<div class="row event-metrics">
    @if($past)
    <span class="tag">لقاء سابق · التسجيل مغلق</span>
    @if(isset($event->actual_attendance))
    <span class="tag mint">{{ mtcIcon('users') }} الحضور الفعلي · {{ number_format($event->actual_attendance) }}</span>
    @endif
    @endif
    @if($event->state==='published')
    <span class="event-views">{{ mtcIcon('eye') }} <b>{{ number_format($event->view_count) }}</b> مشاهدة</span>
    @endif
</div>
@endif
@if(!$past && $event->capacity !== null)
<div class="line">{{mtcIcon('users')}} <span>الحد الأقصى للحضور · <strong>{{number_format($event->capacity)}}</strong></span></div>
@endif
@if($event->state==='published')
@if(!$past)
<div class="event-totals" role="group" aria-label="ملخص الحضور">
@foreach([['confirmed','user-check','أكّدوا الحضور'],['maybe','circle-help','يمكن يحضروا'],['waiting','clock-3','قائمة الانتظار']] as [$status,$icon,$label])
<div class="reply-{{$status}}"><span>{{mtcIcon($icon)}} <strong>{{number_format($counts->get($status,0))}}</strong></span> {{$label}}</div>
@endforeach
</div>
@endif
@if(!$past)
<div class="row">@include('partials.event-calendar')</div>
@endif
@include('partials.share', ['shareUrl'=>url('/events/'.$event->id), 'shareLabel'=>'Share', 'shareTitle'=>$event->title])
@endif
@if(!$past && $me && $event->state==='published')
@if(now()->lt($event->starts))
<form action="/events/{{$event->id}}/rsvp" method="post" class="highlight stack">@csrf
@php
    $answer=$mine?->state;
    $full=$event->capacity && $confirmedCount>=$event->capacity;
    $wait=$position || ($full && $answer!=='confirmed');
    $missingBasics=\App\Support\MemberBasics::missing($me);
    $alreadyRegistered=in_array($answer,['confirmed','waiting'],true);
@endphp
<h2>هتحضر اللقاء؟</h2>
<p>لو أكّدت حضورك، اسمك هيظهر للمسجّلين في الموقع. ردود «يمكن أحضر» و«مش هحضر» بتظهر للأعضاء المقبولين بس.</p>
<input type="hidden" name="share_reply" value="1">
@if(in_array($answer,['maybe','declined'],true) && !$mine->share_reply)
<small>ردّك السابق لسه خاص. لو عايز اسمك يظهر، اختار ردّك تاني.</small>
@endif
<small class="muted">عند تأكيد الحضور، يقدر مدير المنصة يعرض وينزّل اسمك وإيميل التواصل أو إيميل الحساب والمسمى الوظيفي ورقم WhatsApp المسجّل لتنظيم اللقاء.</small>
@if($position)<strong>ترتيبك في الانتظار · {{$position}}</strong>
@elseif($wait)<p>العدد اكتمل. لو انضمّيت للانتظار، هيتأكد مكانك تلقائيًا لما ييجي دورك.</p>@endif
@if($missingBasics)
<div class="stack compact">
@if($answer==='waiting' && in_array('whatsapp',$missingBasics,true))
<b>سجّل رقم موبايلك عشان نقدر نأكّد مكانك</b>
<p>ترتيبك محفوظ. لو مكان فضي قبل ما تسجّل رقم صحيح، هيروح لأول حد بعدك مستوفي الشروط. لما تحفظ الرقم هنراجع دورك تلقائيًا.</p>
@else
<b>{{$alreadyRegistered?'كمّل بيانات حسابك من غير ما تغيّر تسجيلك':'كمّل بيانات حسابك عشان تأكّد حضورك أو تنضم للانتظار'}}</b>
@endif
@include('partials.account-basics',['fields'=>$missingBasics])
<small class="muted">البيانات هتتحفظ في حسابك. {{ $me->state === 'active' ? 'المسمى الوظيفي بيظهر في بروفايلك.' : 'مش محتاج تنشر بروفايلك.' }}</small>
@if($alreadyRegistered)<button name="action" value="complete">حفظ بياناتي</button>@endif
</div>
@endif
<div class="rsvp-choices">
@foreach([[$wait?'wait':'join',$wait?'waiting':'confirmed',$wait?'انضم للانتظار':'هحضر'],['maybe','maybe','يمكن أحضر'],['declined','declined','مش هحضر']] as [$action,$state,$label])
<button type="submit" name="action" value="{{$action}}" aria-pressed="{{$answer===$state?'true':'false'}}" class="answer-{{$state}}" @disabled($missingBasics && $alreadyRegistered && $answer===$state) @if(in_array($action,['maybe','declined'],true)) formnovalidate @endif>{{mtcIcon(['confirmed'=>'circle-check','waiting'=>'clock-3','maybe'=>'circle-help','declined'=>'x'][$state])}}<span>{{$label}}</span></button>
@endforeach
</div>
@if($mine)<div class="spread"><small>ردك الحالي · <b>{{['confirmed'=>'هحضر','waiting'=>'في الانتظار','maybe'=>'يمكن أحضر','declined'=>'مش هحضر'][$answer]??stateLabel($answer)}}</b> · تقدر تغيّره لحد بداية اللقاء.</small><button name="action" value="leave" class="plain" formnovalidate>مسح الرد</button></div>@endif
</form>
@else<p>انتهى التسجيل في المناسبة.</p>@endif
@endif
</section>
<section class="panel event-section" aria-labelledby="event-details">
    <h2 id="event-details">{{mtcIcon('message-square-text')}} وصف وتفاصيل اللقاء</h2>
    <p class="copy" dir="auto">{{$event->description}}</p>
</section>
@php
    $entries = \App\Support\EventAgenda::entries($event->agenda ?? null);
@endphp
@if($entries)
<section class="panel event-section" aria-labelledby="event-agenda">
    <h2 id="event-agenda">{{mtcIcon('clock-3')}} أجندة اليوم</h2>
    <ol class="event-agenda" role="list">
        @foreach($entries as $entry)
        <li>
            @if($entry['time'] !== '')
            <span class="agenda-time"><bdi>{{ $entry['time'] }}</bdi></span>
            @endif
            <div>
                @if($entry['title'] !== '')<h3 dir="auto">{{ $entry['title'] }}</h3>@endif
                @if($entry['details'] !== '')<p class="copy" dir="auto">{{ trim($entry['details']) }}</p>@endif
            </div>
        </li>
        @endforeach
    </ol>
</section>
@endif
@if($past && $event->photos)
<div class="panel event-photos">
    @include('partials.gallery', ['site' => ['photos' => $event->photos], 'section' => ['title' => 'صور اللقاء', 'body' => '']])
</div>
@endif
</div>
@if($hasRoster)
@guest
<aside class="panel stack guest-event" aria-label="حضور المناسبة">
@if(now()->lt($event->starts))
<h2>هتحضر اللقاء؟</h2>
<p>سجّل دخولك عشان تسجّل حضورك وتشوف مين هيحضر.</p>
@else
<h2>التسجيل انتهى</h2>
<p>سجّل دخولك عشان تشوف مين أكّد حضوره.</p>
@endif
<a class="btn" href="/login?event={{$event->id}}">تسجيل الدخول {{mtcIcon('arrow-left')}}</a>
@if(config('mtc.registration'))
<a class="btn outline" href="/register?event={{$event->id}}">{{mtcIcon('user-plus')}} إنشاء حساب</a>
@endif
</aside>
@else
<aside class="stack event-side" aria-label="حضور المناسبة">
@php
    $tabs = [
        'confirmed'=>['أكّدوا الحضور','circle-check','لسه مفيش تأكيدات.'],
        'maybe'=>['يمكن يحضروا','circle-help','لسه محدش اختار «يمكن أحضر».'],
        'declined'=>['مش هيحضروا','x','مفيش اعتذارات عن الحضور.'],
    ];
    $rosterUrl = '/events/'.$event->id.'?reply='.$reply.'#event-attending';
@endphp
@foreach(['attending'=>$attendees,'queue'=>$waiting] as $key=>$list)
@continue($key==='queue' && !$waiting?->total())
<section class="panel event-roster" id="event-{{$key}}">
@if($key==='attending')
<h2>{{mtcIcon('users')}} ردود الحضور</h2>
<nav class="reply-tabs" aria-label="ردود الحضور">
@foreach($tabs as $state=>[$label,$icon])
<a class="reply-{{$state}}" href="/events/{{$event->id}}?reply={{$state}}#event-attending" @if($reply===$state)aria-current="page"@endif>
<span>{{mtcIcon($icon)}} {{number_format($counts->get($state,0))}}</span>{{$label}}
</a>
@endforeach
</nav>
@endif
@if(!$list)
<p class="roster-note">{{$tabs[$reply][0]}} · {{number_format($counts->get($reply,0))}}</p>
<small class="muted">الأسماء متاحة للأعضاء المقبولين.</small>
@else
<details open>
<summary>
@if($key==='queue')
{{mtcIcon('clock-3')}} الانتظار <span class="tag mint">{{number_format($list->total())}}</span>
@else
<span class="show-names">عرض الأسماء</span><span class="hide-names">الأسماء</span>
@endif
{{mtcIcon('chevron-down')}}</summary>
@if($key==='attending' && ($list->total()>8 || request()->filled('attendee')))
<form class="row" action="/events/{{$event->id}}#event-attending">
<input type="hidden" name="reply" value="{{$reply}}">
<input name="attendee" value="{{request('attendee')}}" type="search" aria-label="بحث بالاسم" maxlength="90" placeholder="ابحث بالاسم">
<button class="soft" aria-label="بحث">{{mtcIcon('search')}}</button>
@if(request()->filled('attendee'))<a href="{{$rosterUrl}}">عرض الكل</a>@endif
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
@if($key==='attending')
<p class="roster-note">{{request()->filled('attendee')?'مفيش أسماء مطابقة.':($counts->get($reply,0)?'مفيش أسماء متاحة للعرض.':$tabs[$reply][2])}}</p>
@endif
@endforelse
@include('partials.pages',['paginator'=>$list])
@if($key==='attending' && $reply!=='confirmed' && !request()->filled('attendee') && $counts->get($reply,0)>$list->total())
<small class="muted">العدد يشمل ردود سابقة من غير عرض الأسماء.</small>
@endif
</details>
@endif
</section>
@endforeach
</aside>
@endguest
@endif
</div>
@endsection
