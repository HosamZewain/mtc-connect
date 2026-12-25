@php
    use App\Support\MemberProfile;
    $pastCount = $registrations->where('phase', 'past')->count();
    $nextCount = $registrations->count() - $pastCount;
@endphp
<section class="panel registrations" id="meetups">
    <h2><span class="section-icon">{{mtcIcon('calendar-check')}}</span>مناسبات مسجّل فيها <span class="tag">{{MemberProfile::number($registrations->count())}}</span></h2>
    @if($pastCount && $nextCount)
    <div class="rsvp-filters" role="group" aria-label="تصفية المناسبات" hidden>
        @foreach(['all'=>['الكل',$registrations->count()],'next'=>['الجاية',$nextCount],'past'=>['السابقة',$pastCount]] as $filter=>[$caption,$count])
            <button type="button" data-phase-filter="{{$filter}}" aria-pressed="{{$filter==='all'?'true':'false'}}">{{$caption}} <b>{{MemberProfile::number($count)}}</b></button>
        @endforeach
    </div>
    @endif
    @foreach($registrations as $event)
        @php
            $start = \Illuminate\Support\Carbon::parse($event->starts)->locale('ar');
            $end = \Illuminate\Support\Carbon::parse($event->ends)->locale('ar');
            $waiting = $event->registration==='waiting';
        @endphp
        <a class="registered-event" href="/events/{{$event->id}}" data-phase="{{$event->phase}}">
            <time datetime="{{$start->toIso8601String()}}"><b>{{MemberProfile::number($start->format('j'))}}</b>{{$start->translatedFormat('F')}}</time>
            <span class="meeting-text"><strong><bdi>{{$event->title}}</bdi></strong>
                <small>{{mtcIcon('clock-3')}} <span>{{MemberProfile::number($start->translatedFormat('g:i A').' – '.$end->translatedFormat('g:i A').' · '.$start->year)}} · <bdi>{{$event->place}}</bdi></span></small>
            </span>
            <span @class(['tag','gray'=>$event->phase==='past','mint'=>!$waiting && $event->phase==='next'])>
                @if($event->phase==='past') انتهت @elseif($waiting) في الانتظار @else {{mtcIcon('circle-check')}} مؤكّد @endif
            </span>
            {{mtcIcon('arrow-left')}}
        </a>
    @endforeach
    @if($own)
        <a class="rsvp-privacy" href="/settings#sharing">{{mtcIcon('globe')}} {{in_array('registrations',$person->share_fields??[],true)?'التسجيلات المؤكدة ظاهرة للعامة':'التسجيلات مخفية عن العامة'}} · تعديل الظهور</a>
    @endif
</section>
