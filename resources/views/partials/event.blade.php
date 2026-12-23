<a class="panel stack event-card" href="/events/{{$event->id}}">
@if($event->cover)<img class="eventcover" alt="غلاف {{$event->title}}" src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}">@endif
<div class="line"><span class="eventdate">{{mtcIcon('calendar-days')}} {{substr($event->starts,8,2)}}</span><div><h3>{{$event->title}}</h3><p>{{startsOn($event->starts)}}</p></div></div>
<div class="stack compact"><div>{{mtcIcon('map-pin')}} {{$event->place}}</div>
<div><span class="tag mint">{{mtcIcon('user-check')}} أكّدوا الحضور · {{number_format($event->confirmed_count)}}</span></div></div>
<div class="spread"><span class="textlink">عرض التفاصيل {{mtcIcon('arrow-left')}}</span>@if(now()->gt($event->ends))<small>انتهت</small>@elseif(isset($rsvps[$event->id]))<span class="tag mint">{{['confirmed'=>'هتحضر','waiting'=>'في الانتظار','maybe'=>'يمكن أحضر','declined'=>'مش هحضر'][$rsvps[$event->id]]??''}}</span>@endif</div></a>
