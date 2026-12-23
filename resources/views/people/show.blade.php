@extends('layout')
@section('title',$person->name)
@push('head')
<link rel="stylesheet" href="/assets/member.css?v=5">
<link rel="stylesheet" href="/assets/member-page.css?v=3">
<script defer src="/assets/member-page.js?v=1"></script>
@endpush
@section('content')
@php
    use App\Support\MemberProfile;
    $canRequest=!$me->is($person)&&!$retry&&!$link&&$person->available&&!$me->hidden;
    $missing=$own?MemberProfile::missing($person,$works):[];
    $shared=$me->is($person)?collect():collect(['skill','specialty','field'])
        ->flatMap(fn($key)=>array_intersect($person->p($key,[]),$me->p($key,[])))
        ->map(fn($id)=>$terms->get($id))->filter()->reject(fn($label)=>in_array($label,['Other','Learning'],true))->unique()->take(2);
    $connected = $link?->state==='accepted';
    $badges = $person->badges();
    $groups = $items->groupBy('side');
    $titles = ['skill'=>'المهارات','specialty'=>'التخصصات','field'=>'المجالات','industry'=>'القطاعات'];
    $expertise = collect($titles)
        ->map(fn($title,$key)=>collect($person->p($key,[]))->unique()->map(fn($id)=>$terms->get($id))->filter()->values())
        ->filter(fn($labels)=>$labels->isNotEmpty());
    $audiences = collect($person->p('links',[]))->pluck('access')
        ->when($person->p('cv'),fn($levels)=>$levels->push($person->p('cv_access')))
        ->unique()->filter(fn($level)=>$memberPreview?$level==='members':$me->allowsAudience($person,$level));
    $socials = collect($person->p('links',[]))->filter(fn($social)=>$audiences->containsStrict($social['access']));
    $showCv = $person->p('cv') && $audiences->containsStrict($person->p('cv_access'));
    $hasSidebar=$connected || $expertise->isNotEmpty() || $badges->isNotEmpty() || $person->p('time') || $showCv;
    $hasMain=$items->isNotEmpty() || $own || $person->p('bio') || $works->isNotEmpty() || $opportunities->total() || $companies->total() || $attended->isNotEmpty();
@endphp
<div class="member-page stack">
@if($cvChanged)
<div class="notice spread"><span>عندك تعديل على الـCV لسه ما اتنشرش. دي النسخة المنشورة من بروفايلك.</span><a href="/profile?tab=review">راجع التعديل وانشره</a></div>
@endif
@if($memberPreview)
<div class="notice spread"><span>معاينة لعضو خارج جهات اتصالك. @if($person->hidden)بروفايلك مخفي حاليًا.@endif</span><a href="/people/{{$person->id}}">رجوع لبروفايلي</a></div>
@endif
<section class="panel identity">
    @if($person->p('cover'))
        <img src="/files/{{$person->id}}/cover?v={{imageVersion($person->p('cover'))}}" class="member-cover" alt="">
    @else
        <div class="member-cover default-cover" aria-hidden="true">
            <svg viewBox="0 0 960 160" preserveAspectRatio="xMidYMid slice" fill="none">
                <defs>
                    <pattern id="dots" width="18" height="18" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.1" fill="white" opacity=".24"/></pattern>
                    <linearGradient id="ribbon"><stop stop-color="#2edbc6"/><stop offset="1" stop-color="#a5fff4"/></linearGradient>
                </defs>
                <path fill="url(#dots)" d="M0 0h960v160H0z"/>
                <g stroke-linecap="round" stroke-linejoin="round">
                    <path stroke="#fff" opacity=".13" stroke-width="82" d="M-10 95L100 -15Q135 -50 170 -15L320 135Q380 195 440 135L630 -55"/>
                    <path stroke="url(#ribbon)" stroke-width="28" d="M100 210L232 78Q263 47 294 78L330 114Q365 149 400 114L548 -34"/>
                    <path stroke="#fff" opacity=".89" stroke-width="8" d="M328 -25L451 98Q483 130 515 98L551 62"/>
                    <circle cx="551" cy="62" r="13" fill="#143da1" stroke="#fff" stroke-width="7"/>
                    <path stroke="#fff" opacity=".35" stroke-width="2" d="M530 195L695 30Q724 1 753 30L916 193M681 204L884 1"/>
                    <circle cx="870" cy="15" r="6" fill="#fff"/><circle cx="750" cy="27" r="5" fill="#8afbed"/>
                </g>
            </svg>
        </div>
    @endif
    <div class="identity-content stack">
        <div class="portrait-row">
            @include('partials.avatar')
            @if($own)
                <a class="btn soft" href="/profile">{{mtcIcon('pencil')}} تعديل البروفايل</a>
            @elseif($memberPreview)
                @if($person->available)<button type="button" disabled title="المعاينة فقط">{{mtcIcon('user-plus')}} طلب تواصل</button>@endif
            @elseif($connected)
                <a href="#contact-info" class="btn soft">{{mtcIcon('user-check')}} بيانات التواصل</a>
            @elseif($link)
                <a class="btn soft" href="/connections">طلب قيد الانتظار</a>
            @elseif($canRequest)
                <a class="btn" data-connect href="#connect">{{mtcIcon('user-plus')}} طلب تواصل</a>
            @endif
        </div>
        <div class="spread name-row">
            <h1><bdi>{{$person->name}}</bdi></h1>
            @if($own && $person->hidden)<a class="tag gray" href="/settings">{{mtcIcon('lock-keyhole')}} بروفايلك مخفي</a>
            @elseif($connected)<span class="tag mint">{{mtcIcon('user-check')}} ضمن جهات اتصالك</span>
            @elseif($retry)<span class="tag gray">تقدر تبعت تاني يوم {{MemberProfile::number(startsOn($retry))}}</span>
            @elseif(!$link && $person->available)<span class="tag mint"><i></i> متاح للتواصل</span>
            @elseif(!$link)<span class="tag gray">طلبات التواصل متوقفة</span>@endif
        </div>
        @if($person->p('role'))
        <div class="member-role" aria-label="المسمى الوظيفي"><bdi>{{$person->p('role')}}</bdi></div>
        @endif
        @if($person->p('city')||is_numeric($person->p('years')))
        <div class="member-meta">
            @if($person->p('city'))<span aria-label="المدينة">{{mtcIcon('map-pin')}}<bdi>{{$person->p('city')}}</bdi></span>@endif
            @if(is_numeric($person->p('years')))<span aria-label="سنوات الخبرة">{{mtcIcon('briefcase-business')}}{{MemberProfile::years($person->p('years'))}}</span>@endif
        </div>
        @endif
        @if($socials->isNotEmpty())
        <div class="member-socials" role="group" aria-label="روابط التواصل">
            @foreach($socials as $social)
            @php($host=parse_url($social['url'],PHP_URL_HOST))
            @php($icon=MemberProfile::icon($social))
            @php($label=$social['label']==='Other'?$host:$social['label'])
            <a href="{{$social['url']}}" target="_blank" rel="noopener noreferrer" title="{{$host}}{{$own?' · '.audienceName($social['access']):''}}" aria-label="{{$label}} · {{$host}}" class="social-{{$icon}}">
                {{mtcIcon($icon)}}<bdi>{{$label}}</bdi>
                @if($own && $social['access']!=='members')<small>{{audienceName($social['access'])}}</small>@endif
            </a>
            @endforeach
        </div>
        @endif
        @if($shared->isNotEmpty())<div class="chips common-interests">{{mtcIcon('sparkles')}} بينكم اهتمام مشترك @foreach($shared as $label)<bdi>{{$label}}</bdi>@endforeach</div>@endif
        @if($own)
        <div class="spread owner-tools"><a class="textlink" href="/people/{{$person->id}}?preview=1">{{mtcIcon('eye')}} شوفه زي الأعضاء</a>
        <span title="من زيارات الأعضاء، بدون احتساب زياراتك">مشاهدات البروفايل · <b>{{MemberProfile::number(number_format($person->profile_views))}}</b></span></div>
        @endif
        @if(!$me->is($person) && !$link && $me->hidden)<a class="small" href="/settings">أظهر بروفايلك من الإعدادات عشان تقدر تبعت طلب تواصل.</a>@endif
    </div>
</section>
@if($hasMain || $hasSidebar)
<div @class(['profile-body','with-sidebar'=>$hasMain && $hasSidebar])>
@if($hasMain)
<div class="stack profile-main">
@if($items->isNotEmpty())
<div class="member-columns offer-list">
@foreach(['offer'=>['أقدر أقدم إيه؟','handshake'],'need'=>['بدور على إيه؟','compass']] as $side=>[$title,$icon])
    @if($groups->has($side))
    <section class="panel cooperation {{$side}}">
        <h2><span class="section-icon">{{mtcIcon($icon)}}</span>{{$title}}</h2>
        @foreach($groups[$side] as $item)
        <article>
            @if($item->private || !$item->active)
            <div class="chips">@if($item->private)<span class="tag gray">{{mtcIcon('lock-keyhole')}} خاص بيا</span>@endif @unless($item->active)<span class="tag pending-note">متوقف</span>@endunless</div>
            @endif
            @if($item->kind || $item->payment)
            <div class="row listing-details">
                @if($item->kind)<span>نوع التعاون <bdi>{{config('mtc.kind_labels')[$item->kind]??$item->kind}}</bdi></span>@endif
                @if($item->payment)<span>المقابل <bdi>{{payName($item->payment)}}</bdi></span>@endif
            </div>
            @endif
            <p class="copy" dir="auto">{{$item->description}}</p>
            @if($side==='offer' && $canRequest)
            <a href="#connect" class="btn request-service" data-connect data-reason="{{MemberProfile::reason($item->description)}}">{{mtcIcon('message-square-text')}} اطلب الخدمة دي</a>
            @elseif($side==='offer' && $connected)
            <a href="#contact-info" class="textlink">{{mtcIcon('messages-square')}} تواصل بخصوص الخدمة</a>
            @elseif($side==='offer' && $memberPreview && $person->available)
            <button class="request-service" disabled>اطلب الخدمة دي</button>
            @endif
        </article>
        @endforeach
    </section>
    @endif
@endforeach
</div>
@endif

@if($missing)
<aside class="highlight stack compact"><h2>بروفايلك ناقصه {{implode(' و',$missing)}}</h2>
<div class="row">@foreach($missing as $tab=>$label)<a class="btn soft" href="/profile?tab={{$tab}}">{{mtcIcon('plus')}} أضف {{$label}}</a>@endforeach</div></aside>
@endif
@if($person->p('bio'))
<section class="panel member-bio"><h2><span class="section-icon">{{mtcIcon('circle-user-round')}}</span>نبذة</h2><p class="copy" dir="auto">{{$person->p('bio')}}</p></section>
@endif
@if($works->isNotEmpty() || $own)
<section class="panel stack" id="work"><div class="spread"><h2><span class="section-icon">{{mtcIcon('images')}}</span>نماذج الأعمال</h2>
@if($own)<a href="/profile/work" class="textlink">{{mtcIcon('plus')}} {{$works->isEmpty()?'أضف عمل':'إدارة الأعمال'}}</a>@endif</div>
@if($works->isNotEmpty())
<div class="work-grid">
@foreach($works as $work)
<article>
<a href="{{$work->url ?: '/people/'.$person->id.'/work/'.$work->id.'?v='.imageVersion($work->image)}}" target="_blank" rel="noopener noreferrer nofollow">
<img loading="lazy" alt="{{$work->title}}" src="/people/{{$person->id}}/work/{{$work->id}}?v={{imageVersion($work->image)}}">
<div class="spread"><bdi>{{$work->title}}</bdi> {{mtcIcon('arrow-up-left')}}</div></a>
@if($own)<small>{{audienceName($work->access)}}</small>@endif
</article>
@endforeach
</div>
@endif
</section>
@endif
@include('people.contributions')
@if($attended->isNotEmpty())
<section class="panel stack past-events">
    <h2><span class="section-icon">{{mtcIcon('calendar-check')}}</span>لقاءات المجتمع @if($attended->isNotEmpty())<span class="tag">{{MemberProfile::number($attended->count())}}</span>@endif</h2>
    @foreach($attended as $event)
    <a class="past-event" href="/events/{{$event->id}}">
        @if($event->cover)<img loading="lazy" src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}" alt="">@endif
        <span><strong>{{$event->title}}</strong><small><time datetime="{{substr($event->starts,0,10)}}">{{memberDate($event->starts)}}</time> · {{$event->place}}</small></span>
        {{mtcIcon('arrow-left')}}
    </a>
    @endforeach
</section>
@endif
</div>
@endif
@if($hasSidebar)
<aside class="stack profile-sidebar" aria-label="الخبرة والمعلومات المهنية">
@if($person->p('time'))
<section class="panel stack compact"><h2><span class="section-icon">{{mtcIcon('clock-3')}}</span>وقت مناسب للتعاون</h2><p dir="auto">{{$person->p('time')}}</p></section>
@endif
@if($expertise->isNotEmpty())
<section class="panel stack skills-panel">
    <h2><span class="section-icon">{{mtcIcon('layers')}}</span>الخبرة والمهارات</h2>
    <dl class="expertise">
        @foreach($expertise as $key=>$labels)
        <div class="expertise-{{$key}}">
            <dt>{{$titles[$key]}}</dt>
            <dd class="chips">@foreach($labels as $label)<bdi class="tag">{{$label}}</bdi>@endforeach</dd>
        </div>
        @endforeach
    </dl>
</section>
@endif
@if($connected)
<section class="panel stack" id="contact-info">
    <div class="spread"><h2><span class="section-icon">{{mtcIcon('messages-square')}}</span>بيانات التواصل</h2><a href="/connections">إدارة الاتصال</a></div>
    <div class="member-columns">
        @if($phone=internationalPhone($person->whatsapp))
        <a class="resource" href="https://wa.me/{{ltrim($phone,'+')}}" rel="noopener" target="_blank">{{mtcIcon('phone')}}<span>WhatsApp<bdi dir="ltr">{{$phone}}</bdi></span></a>
        @else<p>رقم WhatsApp محتاج مراجعة. استخدم الإيميل للتواصل حاليًا.</p>@endif
        <a class="resource" href="mailto:{{$person->p('contact')?:$person->email}}">{{mtcIcon('mail')}}<span>الإيميل<bdi dir="ltr">{{$person->p('contact')?:$person->email}}</bdi></span></a>
    </div>
</section>
@endif

@if($badges->isNotEmpty())
<section class="panel stack compact"><h2><span class="section-icon">{{mtcIcon('award')}}</span>الشارات</h2>
<div class="chips">@foreach($badges as $badge)@include('partials.badge')@endforeach</div></section>
@endif
@if($showCv)
<section class="panel stack">
    <h2><span class="section-icon">{{mtcIcon('files')}}</span>السيرة الذاتية</h2>
    <div class="spread"><a class="btn soft" href="/files/{{$person->id}}/cv?v={{imageVersion($person->p('cv'))}}"  target="_blank" rel="noopener">{{mtcIcon('files')}} عرض الـCV</a>
        @if($own)<small class="muted">{{audienceName($person->p('cv_access'))}}</small>@endif
        <a class="textlink" href="/files/{{$person->id}}/cv?download=1&amp;v={{imageVersion($person->p('cv'))}}" >{{mtcIcon('download')}} تحميل</a>
    </div>
</section>
@endif

</aside>
@endif
</div>
@endif
@if($person->shareUrl())
    @include('partials.share',['shareUrl'=>$person->shareUrl(),'manage'=>$own])
@elseif($own)
    <a href="/settings#sharing" class="textlink">{{mtcIcon('share-2')}} إعداد المشاركة العامة</a>
@endif
@if($network && $network->total())
<section class="panel stack" id="connections">
<div class="spread"><h2><span class="section-icon">{{mtcIcon('users')}}</span> Connections <span class="tag">{{MemberProfile::number($network->total())}}</span></h2>
@if($own)<a href="/settings#visibility">خصوصية القائمة</a>@endif</div>
<div class="network-grid">
@foreach($network as $contact)
<a class="line" href="/people/{{$contact->id}}">@include('partials.avatar',['person'=>$contact])
<span><bdi>{{$contact->name}}</bdi>@if($contact->p('role'))<small><bdi>{{$contact->p('role')}}</bdi></small>@endif</span></a>
@endforeach
</div>
@if($network->hasPages())
<nav class="row" aria-label="تصفح جهات الاتصال">
@if($network->previousPageUrl())<a class="btn soft" href="{{$network->previousPageUrl()}}">السابق</a>@endif
@if($network->nextPageUrl())<a class="btn soft" href="{{$network->nextPageUrl()}}">التالي</a>@endif
</nav>
@endif
</section>
@elseif($own && $person->hide_connections)
<a href="/settings#visibility" class="textlink">{{mtcIcon('lock-keyhole')}} قائمة Connections مخفية · تعديل الخصوصية</a>
@endif
@if($person->joined_at)<div class="line member-joined">{{mtcIcon('calendar-days')}} تاريخ الانضمام <time datetime="{{$person->joined_at->toDateString()}}">{{memberDate($person->joined_at)}}</time></div>@endif
@if(!$me->is($person))
@if($canRequest)@include('people.connect')@endif
<div class="spread">@include('partials.report',['kind'=>'profile','target'=>$person->id])<form action="/block/{{$person->id}}" method="post" data-confirm="هيتوقف التواصل وتتقفل أي علاقة قائمة بينكم. استمرار؟">@csrf<button class="plain danger">حظر العضو</button></form></div>
@endif
</div>
@endsection
