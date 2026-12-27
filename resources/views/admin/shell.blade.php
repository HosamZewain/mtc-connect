<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('title') · إدارة DTC Connect</title>
<meta name="robots" content="noindex,nofollow"><meta name="csrf-token" content="{{csrf_token()}}">
<link rel="icon" href="/favicon.ico?v=dtc1"><link rel="manifest" href="/manifest.webmanifest?v=dtc1">
<link rel="preload" href="/assets/cairo-arabic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/style.css?v=4">
<link rel="stylesheet" href="/assets/companies.css?v=1">
<script defer src="/assets/app.js?v=6"></script>
<script defer src="/assets/pwa-session.js?v=1" data-viewer="{{ auth()->id() }}"></script>
@stack('head')
<link rel="stylesheet" href="/assets/admin.css?v=1">
<script defer src="/assets/admin.js?v=1"></script>
</head>
@php
$me=auth()->user();
$nav??=\App\Http\Controllers\AdminController::nav();
$page??=request()->segment(2);
$groups=['نظرة عامة'=>['dashboard'],'المجتمع'=>['members','companies','opps','events','reports','deletion'],'المحتوى'=>['terms','badges','gallery','site','news'],'النظام'=>['access','audit']];
@endphp
<body class="console">
<a class="skip" href="#content">انتقل للمحتوى</a>
<aside class="rail">
<a href="/admin" class="logo" dir="ltr"><img src="/assets/mark.svg?v=dtc1" width="58" height="38" alt="DTC"><b>Connect</b></a>
<details open id="admin-nav"><summary>{{mtcIcon('menu')}} كل أقسام الإدارة {{mtcIcon('chevron-down')}}</summary>
<nav aria-label="أقسام الإدارة">
@foreach($groups as $group=>$keys)
@if(array_intersect($keys,array_keys($nav)))
<h2>{{$group}}</h2>
@foreach($keys as $key)
@isset($nav[$key])
<a href="/admin/{{$key}}" @if($key===$page) aria-current="page" @endif>{{mtcIcon($nav[$key][1])}} {{$nav[$key][0]}} @if(!empty($counts[$key]))<small>{{$counts[$key]}}</small>@endif</a>
@endisset
@endforeach
@endif
@endforeach
</nav></details>
</aside>
<div class="workspace">
<header class="admin-bar"><a href="/">{{mtcIcon('arrow-right')}} رجوع للمجتمع</a><a href="/settings">{{mtcIcon('circle-user-round')}} <bdi>{{$me->name}}</bdi><small>{{$me->super?'مدير المنصة':'مشرف'}}</small></a></header>
<main id="content">
@if(session('ok'))<div class="notice" role="status">{{mtcIcon('circle-check')}} {{session('ok')}}</div>@endif
@if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<div>{{$error}}</div>@endforeach</div>@endif
@isset($u)
<div class="spread page-heading">
<div><small>إدارة المجتمع</small><h1>{{$nav[$page][0]}} @if($rows)<span class="tag">{{$rows->total()}} نتيجة</span>@endif</h1></div>
<div class="row">@stack('actions')
@if($page==='dashboard')<small class="muted">آخر تحديث {{startsOn($stats['at'])}} بتوقيت القاهرة</small>@endif
</div></div>
@endisset
@yield('content')
</main>
</div></body></html>
