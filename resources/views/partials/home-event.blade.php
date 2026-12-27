@php
    $eventUrl='/events/'.$event->id;
    $cover=$event->cover ? $eventUrl.'/cover?v='.imageVersion($event->cover) : (!empty($event->photos) ? '/'.$event->photos[0] : null);
    $answer=$rsvps[$event->id]??null;
    $titles=explode(' — ', $event->title, 2);
    $meetupNumber = null;
    if ($featured && preg_match('/^Meetup\s+#(\d+):\s*(.+)$/iu', $titles[0], $parts)) {
        $meetupNumber = $parts[1];
        $titles[0] = $parts[2];
    }
    $starts=\Illuminate\Support\Carbon::parse($event->starts);
@endphp
<article @class(['hub-event','hub-featured'=>$featured,'hub-meet hub-panel'=>!$featured])>
    @if($featured)
        @include('partials.home-art')
        <div class="hub-kicker">
            <span class="hub-flag">{{$starts->isPast()?'شغّال دلوقتي':'اللقاء الجاي'}}@if($meetupNumber) <bdi dir="ltr">#{{$meetupNumber}}</bdi>@endif</span>
            @if($cover)<a href="{{$cover}}" target="_blank" rel="noopener" aria-label="عرض غلاف اللقاء" title="عرض غلاف اللقاء">{{mtcIcon('images')}}</a>@endif
        </div>
    @elseif($cover)
        <img src="{{$cover}}" alt="" loading="lazy">
    @else
        <span class="hub-calendar">{{mtcIcon('calendar-days')}}</span>
    @endif
    <div class="hub-event-text">
        <h3><a href="{{$eventUrl}}" aria-label="{{$event->title}}"><bdi>{{$titles[0]}}</bdi>@isset($titles[1])<small><bdi>{{$titles[1]}}</bdi></small>@endisset</a></h3>
        <div class="hub-meta">
            <div class="line">{{mtcIcon('calendar-days')}}<time datetime="{{$starts->toIso8601String()}}">{{$starts->locale('ar')->translatedFormat('l j F Y · g:i A')}}</time></div>
            @include('partials.event-place')
        </div>
    </div>
    <div class="hub-attendance">
        @include('partials.event-attendance')
        @if($answer)<span class="tag mint">{{['confirmed'=>'هتحضر','waiting'=>'في الانتظار','maybe'=>'يمكن أحضر','declined'=>'مش هحضر'][$answer]??''}}</span>@endif
    </div>
    @if($featured)<a href="{{$eventUrl}}" class="hub-cta">تفاصيل اللقاء {{mtcIcon('arrow-left')}}</a>
    @else<span class="hub-arrow">{{mtcIcon('arrow-left')}}</span>@endif
</article>
