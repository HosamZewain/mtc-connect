@extends('layout')
@push('head')
<link rel="stylesheet" href="/assets/member.css?v=5">
<link rel="stylesheet" href="/assets/member-page.css?v=4">
<script defer src="/assets/member-page.js?v=2"></script>
@endpush
@section('content')
@php
    use App\Support\MemberProfile;
@endphp
<div class="member-page stack">
@yield('profile-before')
<section class="panel identity">
    @if($coverUrl)
        <img src="{{$coverUrl}}" class="member-cover" alt="">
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
            @yield('portrait')
        </div>
        <div class="spread name-row">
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
        @if($city||is_numeric($years))
        <div class="member-meta">
            @if($city)<span aria-label="المدينة">{{mtcIcon('map-pin')}}<bdi>{{$city}}</bdi></span>@endif
            @if(is_numeric($years))<span aria-label="سنوات الخبرة">{{mtcIcon('briefcase-business')}}{{MemberProfile::years($years)}}</span>@endif
        </div>
        @endif
        @if($socials->isNotEmpty())
        <div class="member-socials" role="group" aria-label="روابط التواصل">
            @foreach($socials as $social)
            @php($host=parse_url($social['url'],PHP_URL_HOST))
            @php($icon=MemberProfile::icon($social))
            @php($label=$social['label']==='Other'?$host:$social['label'])
            <a href="{{$social['url']}}" target="_blank" rel="{{$publicView?'ugc nofollow noreferrer noopener':'noopener noreferrer'}}" title="{{$host}}{{$own?' · '.audienceName($social['access']):''}}" aria-label="{{$label}} · {{$host}}" class="social-{{$icon}}">
                {{mtcIcon($icon)}}<bdi>{{$label}}</bdi>
                @if($own && $social['access']!=='members')<small>{{audienceName($social['access'])}}</small>@endif
            </a>
            @endforeach
        </div>
        @endif
        @yield('member-tools')
    </div>
</section>
@if($hasMain || $hasSidebar)
<div @class(['profile-body','with-sidebar'=>$hasMain && $hasSidebar])>
@if($hasMain)
<div class="stack profile-main">
@if($groups->isNotEmpty())
<div class="member-columns offer-list">
@foreach(['offer'=>['أقدر أقدم إيه؟','handshake'],'need'=>['بدور على إيه؟','compass']] as $side=>[$sideTitle,$icon])
    @if($groups->has($side))
    <section class="panel cooperation {{$side}}">
        <h2><span class="section-icon">{{mtcIcon($icon)}}</span>{{$sideTitle}}</h2>
        @foreach($groups[$side] as $item)
        <article>
            @if(!$publicView && ($item->private || !$item->active))
            <div class="chips">@if($item->private)<span class="tag gray">{{mtcIcon('lock-keyhole')}} خاص بيا</span>@endif @unless($item->active)<span class="tag pending-note">متوقف</span>@endunless</div>
            @endif
            @if($item->kind || $item->payment)
            <div class="row listing-details">
                @if($item->kind)<span>نوع التعاون <bdi>{{config('mtc.kind_labels')[$item->kind]??$item->kind}}</bdi></span>@endif
                @if($item->payment)<span>المقابل <bdi>{{payName($item->payment)}}</bdi></span>@endif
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

@yield('completion')
@if($bio)
<section class="panel member-bio"><h2><span class="section-icon">{{mtcIcon('circle-user-round')}}</span>نبذة</h2><p class="copy" dir="auto">{{$bio}}</p></section>
@endif
@yield('contributions')
</div>
@endif
@if($hasSidebar)
<aside class="stack profile-sidebar" aria-label="الخبرة والمعلومات المهنية">
@if($time)
<section class="panel stack compact"><h2><span class="section-icon">{{mtcIcon('clock-3')}}</span>وقت مناسب للتعاون</h2><p dir="auto">{{$time}}</p></section>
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
@if($joined)
<div class="line member-joined">{{mtcIcon('calendar-days')}} تاريخ الانضمام <time @if($joinedDate) datetime="{{$joinedDate}}" @endif>{{$joined}}</time></div>
@endif
@yield('profile-after')
</div>
@endsection
