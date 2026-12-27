@php
$me=auth()->user();
$active=$me?->state==='active';
$browse=$me?->canBrowse();
$isPublic=request()->is('/','home')||isset($preview);
$links=['home'=>['الرئيسية','house'],'people'=>['الأعضاء','users'],'companies'=>['الشركات','building-2'],'opportunities'=>['الفرص','briefcase-business'],'events'=>['المناسبات','calendar-days'],'connections'=>['التواصل','messages-square']];
if($browse && !$active){
    unset($links['connections']);
    if($me->state==='pending') $links['status']=['طلبي','clock-3'];
    else $links['profile']=['بروفايلي','user-round'];
}
$memberShell = $browse && !isset($preview);
$currentSection = ($memberHome ?? false) ? 'home' : request()->segment(1);
if (request()->routeIs('shared.profile')) $currentSection='people';
if ($currentSection==='people' && request()->is('people/*') && isset($person) && $me?->is($person)) $currentSection='profile';
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
@include('partials.seo')
<meta name="apple-mobile-web-app-title" content="DTC Connect">
<meta name="mobile-web-app-capable" content="yes">
<meta name="theme-color"  content="#214bdb"><meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="/favicon.ico?v=dtc1"><link rel="apple-touch-icon" href="/assets/icon-192.png?v=dtc1"><link rel="manifest" href="/manifest.webmanifest?v=dtc1">
<link rel="preload" href="/assets/cairo-arabic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/style.css?v=4">
<script defer src="/assets/app.js?v=6"></script>
<script defer src="/assets/pwa-session.js?v=1" data-viewer="{{ auth()->id() }}"></script>
@if(auth()->check() && auth()->user()->state!=='suspended')
<link rel="stylesheet" href="/assets/alert-menu.css?v=1">
<script defer src="/assets/alert-menu.js?v=1"></script>
@endif
@stack('head')
<link rel="stylesheet" href="/assets/community.css?v=3">
@auth<link rel="stylesheet" href="/assets/member-tools.css?v=1">@endauth
@if(auth()->user()?->canBrowse())<link rel="stylesheet" href="/assets/companies.css?v=1">@endif
@if($memberShell)
<link rel="stylesheet" href="/assets/member-home.css?v=2">
<script defer src="/assets/member-home.js?v=1"></script>
@endif
</head>
<body class="{{ $memberShell?'dashboard':($isPublic?'landing':'app') }} {{ $browse?'member':'' }}">
<a class="skip" href="#content">انتقل للمحتوى</a>
@if(isset($preview))<div class="banner">معاينة خاصة للصفحة · <a href="/admin/site">الرجوع للمحرر</a></div>@endif
@if($memberShell)
@include('partials.home-nav')
@else
<header class="top"><div class="wrap bar">
<a href="/" class="logo" dir="ltr"><img src="/assets/mark.svg?v=dtc1" alt="DTC" width="64" height="42"><b>Connect</b></a>
@if($isPublic)
<nav class="publiclinks"><a href="#intro">الرئيسية</a><a href="#members">الأعضاء</a><a href="/events">المناسبات</a> @if($site['gallery']['visible']&&$site['photos'])<a href="#gallery">لقاءاتنا</a>@endif @if($site['join']['visible'])<a href="#join">عن المجتمع</a>@endif</nav>
@endif
@php($eventReturn=request()->routeIs('events.show')?'?event='.request()->route('id'):'')
<div class="actions">
@if($me)
@if($me->state!=='suspended')
@include('partials.alert-menu')
@endif
<details class="menu"><summary aria-label="حسابي">@include('partials.avatar',['person'=>$me]) {{mtcIcon('chevron-down')}}</summary><div class="drop">
<b>{{$me->name}}</b>
@if($active)<a href="/people/{{$me->id}}">بروفايلي</a><a href="/profile">تعديل البروفايل</a><a href="/companies?mine=1">شركات أضفتها</a><a href="/opportunities?mine=1">فرص أضفتها</a><a href="/opportunities?interested=1">اهتماماتي</a>@else
@if(in_array($me->state,['draft','revise']))<a href="/profile">كمّل بروفايلك</a>@endif
<a href="/status">حالة العضوية</a>@endif
@if($me->staff())<a href="/admin">لوحة الإدارة</a>@endif
@if($me->state!=='suspended')<a href="/alerts#install-panel">تثبيت التطبيق والإشعارات</a>@endif
<a href="/settings">إعدادات الحساب</a><form method="post" action="/logout">@csrf<button class="plain danger">{{mtcIcon('log-out')}} تسجيل خروج</button></form></div></details>
@else
@if(!request()->is('login'))<a href="/login{{$eventReturn}}" class="loginlink">تسجيل الدخول</a>@endif
@if(!request()->is('register') && !request()->routeIs('shared.profile'))<a class="btn" href="/register{{$eventReturn}}">{{$site['cta']??'انضم للمجتمع'}} {{mtcIcon('arrow-up-left')}}</a>@endif
@endif
</div></div></header>
@endif
<main id="content" class="{{ $memberShell ? 'main hub-content' : ($isPublic?'':'wrap main') }}">
@if($memberShell && !($memberHome ?? false))
    @include('partials.member-toolbar')
@endif
@if(session('ok'))<div class="notice wrap" role="status">{{mtcIcon('circle-check')}} {{session('ok')}}</div>@endif
@php($globalErrors=collect($errors->messages())->except(old('connect_form')?['reason','message']:(old('interest_form')?['message']:(request()->is('profile')&&request('tab','basics')==='basics'?['whatsapp']:[])))->flatten()->all())
@if($globalErrors)<div class="notice error wrap" role="alert">@foreach($globalErrors as $error)<div>{{$error}}</div>@endforeach</div>@endif
@if($browse && !$active && request()->is('/','home','people','events','events/*','opportunities','opportunities/*','companies','companies/*'))
<div class="notice wrap spread">
    @if($me->state==='pending')
    <span>{{mtcIcon('clock-3')}} بروفايلك قيد المراجعة. تقدر تفتح بروفايلات الأعضاء وتتفاعل بعد الموافقة.</span>
    <a href="/status" class="textlink">تابع طلبك {{mtcIcon('arrow-left')}}</a>
    @else
    <span>{{mtcIcon('lock-keyhole')}} انشر بروفايلك عشان تفتح بروفايلات الأعضاء وتتفاعل معاهم. تقدر تتصفح وتسجّل حضورك دلوقتي.</span>
    <a href="/profile" class="textlink">كمّل بروفايلك {{mtcIcon('arrow-left')}}</a>
    @endif
</div>
@endif
@yield('content')
</main>
@unless($memberShell)
<footer><div class="wrap bar"><b dir="ltr">DTC Connect © {{date('Y')}}</b><span>Delta Tech Community</span><a href="/">صفحة المجتمع</a></div></footer>
@endunless
@stack('scripts')
</body></html>
