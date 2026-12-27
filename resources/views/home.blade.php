@php($isActive=$me->state==='active')
<header class="hub-head">
    <div>
        <h1>أهلًا يا <bdi>{{Str::before(trim($me->name),' ')}}</bdi></h1>
        @if($site['intro']['visible'])
            <p>{{$site['intro']['title']===siteDefaults()['intro']['title']?'شوف الجديد في مجتمع الدلتا للتكنولوجيا':$site['intro']['title']}}</p>
        @endif
    </div>
    <div class="hub-tools">
        <form class="hub-search" method="get" action="/people" role="search">
            <button type="submit" aria-label="بحث">{{mtcIcon('search')}}</button>
            <input type="search" name="q" maxlength="100" aria-label="البحث في الأعضاء" placeholder="ابحث عن عضو أو مهارة">
        </form>
        @include('partials.alert-menu')
    </div>
</header>

@include('partials.unpublished-profile')
@if($me->super&&str_ends_with($me->email,'@mtc.invalid'))<a class="notice" href="/settings">حدّث إيميل الإدارة وكلمة المرور من الإعدادات</a>@endif
@if($me->whatsapp&&!internationalPhone($me->whatsapp))<p class="notice">رقم WhatsApp محتاج مراجعة. <a href="/profile?tab=basics">راجع الرقم وانشر التحديث</a></p>@endif
@if($me->hidden)<p class="notice">بروفايلك مخفي حاليًا. <a href="/settings">إعدادات الظهور</a></p>@endif

@if($site['stats']['visible'])
@php($labels=$site['stats']['body']===siteDefaults()['stats']['body'] ? ['عضو مسجّل','بروفايل منشور','شركات','فرص','لقاءات'] : \App\Support\CommunityStats::labels($site['stats']['body']))
<section class="hub-stats hub-panel" aria-label="{{$site['stats']['title']}}">
    @foreach(['registered'=>['users',0],'published'=>['badge-check',1],'companies'=>['building-2',2],'events'=>['calendar-days',4]] as $metric=>[$icon,$index])
        <div><i>{{mtcIcon($icon)}}</i><span><b>{{number_format($stats[$metric])}}</b>{{$labels[$index]}}</span></div>
    @endforeach
</section>
@endif

<div class="hub-grid">
    <div class="hub-stack">
        @if($events->isNotEmpty())
            @include('partials.home-event',['event'=>$events->first(),'featured'=>true])
        @endif
        <section class="hub-upcoming">
            <div class="spread"><h2>{{$events->count()===1?'المناسبات':'اللقاءات القادمة'}}</h2><a href="/events" class="hub-more">كل المناسبات {{mtcIcon('arrow-left')}}</a></div>
            @forelse($events->skip(1) as $event)
                @include('partials.home-event',['featured'=>false])
            @empty
                @if($events->isEmpty())<p class="hub-panel hub-empty">لسه مفيش مناسبات جاية. <a href="/events">شوف اللقاءات السابقة</a></p>@endif
            @endforelse
        </section>
        <section class="hub-panel hub-opps">
            <div class="spread"><h2>أحدث الفرص @if($site['stats']['visible'] && $stats['opportunities'])<span class="tag">{{number_format($stats['opportunities'])}}</span>@endif</h2><a class="hub-more" href="/opportunities">كل الفرص {{mtcIcon('arrow-left')}}</a></div>
            @foreach($opps as $row)
                @include('partials.opp')
            @endforeach
            @if($isActive || $opps->isEmpty())
                <div class="spread">
                    @if($opps->isEmpty())<p>{{$isActive?'عندك فرصة شغل أو بتدور على شريك؟':'لسه مفيش فرص منشورة.'}}</p>@endif
                    @if($isActive)<a class="hub-more" href="/opportunities/edit">{{mtcIcon('plus')}} أضف فرصة</a>@endif
                </div>
            @endif
        </section>
    </div>
    <div class="hub-stack">
        @if($isActive && $requests->isNotEmpty())
            <section class="hub-panel hub-requests">
                <div class="spread"><h2>طلبات التواصل</h2><a class="hub-more" href="/connections">الكل {{mtcIcon('arrow-left')}}</a></div>
                @foreach($requests as $req)
                    <a class="hub-member" href="/connections">{{mtcIcon('user-plus')}}<span><bdi>{{$senders[$req->sender]??''}}</bdi><small>{{$req->reason}}</small></span></a>
                @endforeach
            </section>
        @endif
        <section class="hub-panel hub-people">
            <div class="spread"><h2>اكتشف الأعضاء</h2><a class="hub-more" href="/people">الكل {{mtcIcon('arrow-left')}}</a></div>
            @forelse($people as $person)
                @php($services=$isActive ? $cards['items']->get($person->id,collect()) : collect())
                <div class="hub-member">
                    <a href="{{$isActive?'/people/'.$person->id:($me->state==='pending'?'/status':'/profile')}}">
                        @include('partials.avatar')
                        <span><bdi>{{$person->name}}</bdi> @if($me->is($person))<span class="tag">أنت</span>@endif
                        <small><bdi>{{$person->p('role') ?: $person->p('city')}}</bdi></small></span>
                    </a>
                    @if($services->isNotEmpty())
                        <details>
                            <summary aria-label="فرص التعاون مع {{$person->name}}" title="فرص التعاون">{{mtcIcon('chevron-down')}}</summary>
                            @foreach($services as $service)
                                <p><b>{{$service->side==='offer'?'بيقدّم':'بيدوّر على'}}</b> · <bdi>{{Str::limit($service->description,100)}}</bdi></p>
                            @endforeach
                        </details>
                    @endif
                </div>
            @empty<p>هنا هتلاقي أعضاء المجتمع بعد قبولهم.</p>@endforelse
        </section>
        <a class="hub-panel hub-wa" href="{{$groupInvite}}" target="_blank" rel="noopener noreferrer" aria-label="انضم للمجتمع في جروب الواتساب">
            <h2>{{mtcIcon('messages-square')}} جروب الواتساب</h2>
            <p>تابع مواعيد اللقاءات واتعرّف على أعضاء المجتمع.</p>
            <span class="hub-cta">انضم للجروب {{mtcIcon('arrow-up-left')}}</span>
        </a>
    </div>
</div>
@if($site['gallery']['visible'] && count($site['photos']))
    @include('partials.gallery',['section'=>$site['gallery']])
@endif
