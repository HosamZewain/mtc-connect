@extends('layout')
@push('head')
<link rel="stylesheet" href="/assets/member.css?v=5">
<link rel="stylesheet" href="/assets/member-page.css?v=6">
<script defer src="/assets/member-page.js?v=3"></script>
@endpush
@section('content')
@php
    use App\Support\MemberProfile;
@endphp
<div class="member-page stack">
@yield('profile-before')
<section class="panel identity">
    <img class="member-cover{{$coverUrl?'':' default-cover'}}" src="{{$coverUrl ?: '/assets/profile-cover.svg?v=1'}}" alt="">
    <div class="identity-content">
        <div class="portrait-row">
            @yield('portrait')
        </div>
        <div class="member-title">
        <div class="name-row">
            <div class="row name-and-share">
                <h1><bdi>{{$displayName}}</bdi></h1>
                @if($own || $publicUrl)
                    <a class="btn soft profile-share-trigger" data-profile-share href="{{$publicUrl ?: '/settings#sharing'}}" aria-label="مشاركة" title="مشاركة" aria-haspopup="dialog" aria-controls="profile-share">{{mtcIcon('share-2')}}</a>
                @endif
            </div>
            @yield('member-status')
        </div>
        @if($role)
        <div class="member-role" aria-label="المسمى الوظيفي"><bdi>{{$role}}</bdi></div>
        @endif
        </div>
        <div class="profile-facts">
        @php($industry=collect($expertise->get('industry'))->first())
        @if($city||is_numeric($years)||$industry)
        <div class="member-meta">
            @if($city)<span aria-label="المدينة">{{mtcIcon('map-pin')}}<bdi>{{$city}}</bdi></span>@endif
            @if(is_numeric($years))<span aria-label="سنوات الخبرة">{{mtcIcon('briefcase-business')}}{{MemberProfile::years($years)}}</span>@endif
            @if($industry)<span>{{mtcIcon('layers')}}<bdi>{{$industry}}</bdi></span>@endif
        </div>
        @endif
        @if($joined)
            <span class="member-joined" aria-label="تاريخ الانضمام">{{mtcIcon('calendar-days')}}<span>عضو منذ <time @if($joinedDate) datetime="{{$joinedDate}}" @endif>{{$joined}}</time></span></span>
        @endif
        @if($socials->isNotEmpty())
        <div class="member-socials" role="group" aria-label="روابط التواصل">
            @foreach($socials as $social)
            @php($host=parse_url($social['url'],PHP_URL_HOST))
            @php($icon=MemberProfile::icon($social))
            @php($label=$social['label']==='Other'?$host:$social['label'])
            <a href="{{$social['url']}}" target="_blank" rel="{{$publicView?'ugc nofollow noreferrer noopener':'noopener noreferrer'}}" title="{{$host}}{{$own?' · '.audienceName($social['access']):''}}" aria-label="{{$label}} · {{$host}}" class="social-{{$icon}}">
                {{mtcIcon($icon)}}
            </a>
            @endforeach
        </div>
        @endif
        </div>
        @yield('member-tools')
    </div>
    @if($expertise->isNotEmpty() || $registrations->isNotEmpty() || $works->isNotEmpty() || $own || $hasCompanies || $hasOpportunities)
    <nav class="member-tabs" aria-label="أقسام البروفايل" hidden>
        <button type="button" data-section="overview" aria-pressed="true">{{mtcIcon('layout-grid')}} نظرة عامة</button>
        @if($expertise->isNotEmpty())<button type="button" data-section="expertise" aria-pressed="false">{{mtcIcon('layers')}}<span><span class="wide-label">الخبرة و</span>المهارات</span></button>@endif
        @if($registrations->isNotEmpty())<button type="button" data-section="meetups" aria-pressed="false">{{mtcIcon('calendar-days')}} المناسبات <span class="tag">{{MemberProfile::number($registrations->count())}}</span></button>@endif
        @if($works->isNotEmpty() || $own)<button type="button" data-section="work" aria-pressed="false">{{mtcIcon('images')}} الأعمال</button>@endif
        @if($hasOpportunities)<button type="button" data-section="member-opportunities" aria-pressed="false">{{mtcIcon('briefcase-business')}} الفرص</button>@endif
        @if($hasCompanies)<button type="button" data-section="member-companies" aria-pressed="false">{{mtcIcon('building-2')}} الشركات</button>@endif
    </nav>
    @endif
</section>
@if($hasMain || $hasSidebar)
<div @class(['profile-body','with-sidebar'=>$hasMain && $hasSidebar])>
@if($hasMain)
<div class="stack profile-main">
@yield('completion')
@if($bio)
<section class="panel member-bio"><h2><span class="section-icon">{{mtcIcon('circle-user-round')}}</span>نبذة عني</h2><p id="profile-bio" class="copy" dir="auto">{{$bio}}</p>
<button class="bio-toggle" type="button" aria-controls="profile-bio" aria-expanded="false" hidden><span>اقرأ المزيد</span>{{mtcIcon('chevron-down')}}</button></section>
@endif
@if($expertise->isNotEmpty())
<section class="panel stack skills-panel" id="expertise">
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
@if($registrations->isNotEmpty())
    @include('people.registrations')
@endif
@if($works->isNotEmpty() || $own)
<section class="panel stack" id="work"><div class="spread"><h2><span class="section-icon">{{mtcIcon('images')}}</span>نماذج الأعمال <span class="tag">{{MemberProfile::number($works->count())}}</span></h2>
@if($own)<a href="/profile/work" class="textlink">{{mtcIcon('plus')}} {{$works->isEmpty()?'أضف عمل':'إدارة الأعمال'}}</a>@endif</div>
@if($works->isNotEmpty())
<div class="work-grid">
@foreach($works as $work)
@php($workImage=$publicView?$work->imageUrl:'/people/'.$person->id.'/work/'.$work->id.'?v='.imageVersion($work->image))
<article>
<a href="{{$work->url ?: $workImage}}" target="_blank" rel="noopener noreferrer nofollow">
<img loading="lazy" alt="{{$work->title}}" src="{{$workImage}}">
<div class="spread"><bdi>{{$work->title}}</bdi> {{mtcIcon('arrow-up-left')}}</div></a>
@if($own)<small>{{audienceName($work->access)}}</small>@endif
</article>
@endforeach
</div>
@endif
</section>
@endif
@yield('contributions')
</div>
@endif
@if($hasSidebar)
<aside class="stack profile-sidebar" aria-label="التعاون والتواصل">
@if($time && !$groups->has('offer'))
<section class="panel stack compact"><h2><span class="section-icon">{{mtcIcon('clock-3')}}</span>وقت مناسب للتعاون</h2><p dir="auto">{{$time}}</p></section>
@endif
@if($groups->isNotEmpty())
<div class="member-columns offer-list">
@foreach(['offer'=>['أقدر أساعدك في إيه؟','handshake'],'need'=>['بدور على إيه؟','compass']] as $side=>[$sideTitle,$icon])
    @if($groups->has($side))
    <section class="panel cooperation {{$side}}">
        <h2><span class="section-icon">{{mtcIcon($icon)}}</span>{{$sideTitle}}</h2>
        @if($side==='offer' && $time)
            <p class="line member-hours" aria-label="وقت مناسب للتعاون">{{mtcIcon('clock-3')}}<bdi>{{$time}}</bdi></p>
        @endif
        @foreach($groups[$side] as $item)
        <article>
            @if(!$publicView && ($item->private || !$item->active))
            <div class="chips">@if($item->private)<span class="tag gray">{{mtcIcon('lock-keyhole')}} خاص بيا</span>@endif @unless($item->active)<span class="tag pending-note">متوقف</span>@endunless</div>
            @endif
            @if($item->kind || $item->payment)
            <div class="row listing-details">
                @if($item->kind)<span><bdi>{{config('mtc.kind_labels')[$item->kind]??$item->kind}}</bdi></span>@endif
                @if($item->payment)<span><bdi class="tag mint">{{payName($item->payment)}}</bdi></span>@endif
            </div>
            @endif
            <p class="copy" dir="auto">{{$item->description}}</p>
            @if(!$publicView && $side==='offer')
                @if($canRequest)
                <a href="#connect" class="btn request-service" data-connect data-reason="{{MemberProfile::reason($item->description)}}">{{mtcIcon('message-square-text')}} اطلب الخدمة دي</a>
                @elseif($connected)
                <a href="#contact-info" class="textlink">{{mtcIcon('messages-square')}} تواصل بخصوص الخدمة</a>
                @elseif($memberPreview && $person->available)
                <button class="request-service" disabled>اطلب الخدمة دي</button>
                @endif
            @endif
        </article>
        @endforeach
    </section>
    @endif
@endforeach
</div>
@endif

@yield('contact-info')
@if($badges->isNotEmpty())
<section class="panel stack compact"><h2><span class="section-icon">{{mtcIcon('award')}}</span>الشارات</h2>
<div class="chips">@foreach($badges as $badge)@include('partials.badge')@endforeach</div></section>
@endif
@yield('cv')
</aside>
@endif
</div>
@endif
@if($own || $publicUrl)
<dialog id="profile-share" aria-labelledby="profile-share-title" @if($own && old('from_profile')==='1' && $errors->any()) data-reopen @endif>
    <div class="stack">
        <div class="spread">
            <h2 id="profile-share-title">{{$publicUrl ? 'مشاركة البروفايل' : 'إعدادات المشاركة العامة'}}</h2>
            <button type="button" class="soft" aria-label="إغلاق" data-close-share>{{mtcIcon('x')}}</button>
        </div>
        @if($publicUrl)
            <p class="muted">أي حد معاه الرابط يقدر يشوف البيانات المتاحة للعامة فقط.</p>
            @include('partials.share',['shareUrl'=>$publicUrl,'profileMenu'=>true])
            @yield('sharing-status')
            @if($own)<a class="textlink" href="/settings#sharing">{{mtcIcon('settings')}} إعدادات المشاركة العامة</a>@endif
        @elseif($own)
            @if(old('from_profile')==='1' && $errors->any())
                <div class="notice error" role="alert">{{$errors->first()}}</div>
            @endif
            @include('partials.sharing-settings',['fromProfile'=>true])
        @endif
    </div>
</dialog>
@endif
@yield('network')
@yield('profile-after')
</div>
@endsection
