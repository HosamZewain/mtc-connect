<article class="panel stack person">
<a class="line cardlink" @if($me->state==='active') href="/people/{{$person->id}}" @endif>@include('partials.avatar',['person'=>$person])<div><h3><bdi>{{$person->name}}</bdi> @if($me->is($person))<span class="tag">أنت</span>@endif</h3>@if($person->p('role'))<p><bdi>{{$person->p('role')}}</bdi></p>@endif
@if($person->p('city')||is_numeric($person->p('years')))
<div class="chips">
@if($person->p('city'))<small class="muted"><bdi>{{$person->p('city')}}</bdi></small>@endif
@if(is_numeric($person->p('years')))<span class="tag gray">{{mtcIcon('briefcase-business')}} {{\App\Support\MemberProfile::years($person->p('years'))}}</span>@endif
</div>
@endif
</div></a>
@if($me->state==='active')
@php($visibleItems=$cards['items']->get($person->id, collect()))
@forelse($visibleItems as $service)
<div class="service-line"><div class="chips"><b>{{$service->side==='offer'?'بيقدّم':'بيدوّر على'}}</b>
@if($service->kind)<bdi>{{config('mtc.kind_labels')[$service->kind]??$service->kind}}</bdi>@endif
@if($service->payment)<span class="tag mint">{{payName($service->payment)}}</span>@endif</div>
<p dir="auto">{{Str::limit($service->description,85)}}</p></div>
@empty<p>{{Str::limit($person->p('bio'),115)}}</p>@endforelse
@endif
<div class="chips">@foreach($cards['badges']->get($person->id,collect())->take(2) as $badge) @include('partials.badge') @endforeach
@foreach($cards['skills']->only($person->p('skill',[]))->take(3) as $skill)<span class="tag">{{$skill}}</span>@endforeach</div>
@if($me->state==='active')
<div class="spread card-end"><small class="{{$person->available?'ready':'muted'}}">{{$person->available?'متاح للتواصل':'الطلبات متوقفة'}}</small><a href="/people/{{$person->id}}" class="textlink">عرض البروفايل {{mtcIcon('arrow-left')}}</a></div>
@else
<a class="textlink card-end" href="{{$me->state==='pending'?'/status':'/profile'}}">{{mtcIcon('lock-keyhole')}} {{$me->state==='pending'?'فتح البروفايل بعد الموافقة':'انشر بروفايلك عشان تفتح البروفايل ده'}}</a>
@endif
</article>
