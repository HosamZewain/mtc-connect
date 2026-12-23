<section class="wrap landing-directory" id="members">
<div class="spread"><h2>أعضاء المجتمع</h2><a href="{{$me?'/status':'/register'}}">انضم للمجتمع {{mtcIcon('arrow-left')}}</a></div>
<div class="grid three">
@forelse($featuredMembers as $member)
<a class="panel line" href="{{$member['url']}}">
@if(isset($member['picture']))<img loading="lazy" src="{{$member['picture']}}" class="avatar" alt="">@else<span class="avatar">{{mtcIcon('users')}}</span>@endif
<div><h3><bdi>{{$member['name']??'عضو في MTC Connect'}}</bdi></h3>@if(isset($member['role']))<p><bdi>{{$member['role']}}</bdi></p>@endif</div>
</a>
@empty
<div class="panel line"><span class="stamp">{{mtcIcon('users')}}</span><p>بعد تسجيل حسابك تقدر تتصفح دليل الأعضاء. انشر بروفايلك عشان تفتح بروفايلاتهم.</p></div>
@endforelse
</div>
</section>
<section class="wrap landing-directory" id="meetups">
<div class="spread"><h2>المناسبات الجاية</h2><a href="{{$me?'/status':'/login'}}">دخول الأعضاء {{mtcIcon('arrow-left')}}</a></div>
<div class="grid three">
@forelse($featuredEvents as $event)
<article class="panel stack">
@if($event->cover)<img class="eventcover full-cover" src="/meetups/{{$event->id}}/cover?v={{substr(hash('sha256',$event->cover),0,16)}}" alt="غلاف {{$event->title}}" loading="lazy">@endif
<h3>{{$event->title}}</h3><div class="line">{{mtcIcon('calendar-days')}} {{memberDate($event->starts)}}</div>
<div><span class="tag mint">{{mtcIcon('user-check')}} أكّدوا الحضور · {{number_format($event->confirmed_count)}}</span></div>
</article>
@empty
<div class="panel line"><span class="stamp">{{mtcIcon('calendar-days')}}</span><p>تابع لقاءات المجتمع وسجّل حضورك بمجرد تسجيل حسابك.</p></div>
@endforelse
</div>
</section>
