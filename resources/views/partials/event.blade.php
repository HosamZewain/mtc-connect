<article class="panel stack event-card">
    @if($event->cover)
        <img class="eventcover" alt="غلاف {{$event->title}}" src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}">
    @elseif(!empty($event->photos))
        <img class="eventcover" alt="غلاف {{$event->title}}" src="/{{$event->photos[0]}}" loading="lazy">
    @else
        <div class="eventcover event-placeholder" aria-hidden="true">{{ mtcIcon('calendar-days') }}</div>
    @endif
    <h3><a class="featured-meetup" href="/events/{{$event->id}}"><bdi>{{$event->title}}</bdi></a></h3>
    <div class="line event-when">{{mtcIcon('calendar-days')}} <span>{{startsOn($event->starts)}}</span></div>
    @include('partials.event-place')
    @include('partials.event-attendance', ['past' => now()->gte($event->ends)])
    <div class="spread event-actions">
        <span class="textlink">عرض التفاصيل {{mtcIcon('arrow-left')}}</span>
        @if(now()->gte($event->ends))
            <small>انتهت</small>
        @elseif(isset($rsvps[$event->id]))
            <span class="tag mint">{{['confirmed'=>'هتحضر','waiting'=>'في الانتظار','maybe'=>'يمكن أحضر','declined'=>'مش هحضر'][$rsvps[$event->id]]??''}}</span>
        @endif
    </div>
</article>
