@extends('layout')
@php
    $memberHome = isset($people) && !isset($preview);
    $groupInvite = 'https://chat.whatsapp.com/FohJxwFObHPKs7AkRUDIt2';
@endphp
@unless($memberHome)
@push('head')
<link rel="stylesheet" href="/assets/community-totals.css?v=1">
<link rel="stylesheet" href="/assets/group-invite.css?v=1">
@endpush
@endunless
@section('content')
@if($memberHome)
    @include('home')
@else
@php
$automatic=\App\Support\Membership::automatic();
if($automatic && $site['join']['body']===siteDefaults()['join']['body']){
    $site['join']['body']='الانضمام متاح من أي مكان لكل المهتمين بالتكنولوجيا والبيزنس من سن ١٨ سنة. كمّل بروفايلك وانشره عشان تتفعّل عضويتك فورًا.';
}
$sections=collect($site)->only(['intro','gallery','features','join','stats'])->where('visible',true);
$sections->put('directory',['order'=>2.5]);
$sections=$sections->sortBy('order');
@endphp
@foreach($sections as $key=>$section)
@if($key==='intro')
<section class="hero" id="intro"><div class="wrap hero-inner">
<div class="hero-copy">
<span class="eyebrow"><i></i> مجتمع الدلتا للتكنولوجيا</span>
<h1>@if($section['title']===siteDefaults()['intro']['title'])مكانك وسط ناس<br><em>بتكمّل خبرتك</em>@else{{$section['title']}}@endif</h1>
<p>{{$section['body']}}</p>
<div class="row"><a class="btn big" href="{{$me?'/status':'/register'}}">{{$me?($me->state==='draft'?'كمّل بروفايلك':'افتح حسابك'):$site['cta']}} {{mtcIcon('arrow-left')}}</a>
@if($site['features']['visible'])<a class="btn outline big" href="#features">اكتشف المنصة {{mtcIcon('chevron-down')}}</a>@endif
</div>
@guest<small class="join-info">الانضمام من سن ١٨ سنة · {{$automatic?'القبول تلقائي عند نشر البروفايل':'الإدارة بتراجع البروفايل قبل القبول'}}</small>@endguest</div>
<div class="hero-art">@include('partials.community')</div>
</div></section>
@elseif($key==='directory')
<a class="wrap group-invite" href="{{$groupInvite}}" target="_blank" rel="noopener noreferrer">
    <span class="group-invite-icon" aria-hidden="true">{{mtcIcon('messages-square')}}</span>
    <strong>انضم للمجتمع في جروب الواتساب</strong>
    <span class="group-invite-action">انضم للجروب {{mtcIcon('arrow-up-left')}}</span>
</a>
@include('partials.public-directory')
@elseif($key==='stats')
@php($labels=\App\Support\CommunityStats::labels($section['body']))
<section class="wrap stats community-totals" aria-label="{{$section['title']}}">
    @foreach(['registered'=>'user-plus','published'=>'users','companies'=>'building-2','opportunities'=>'briefcase-business','events'=>'calendar-days'] as $metric=>$icon)
    <div>
        <span class="stamp">{{mtcIcon($icon)}}</span>
        <span><strong>{{number_format($stats[$metric])}}</strong>{{$labels[$loop->index]}}</span>
    </div>
    @endforeach
</section>
@elseif($key==='features')
<section class="wrap publicsection" id="features"><h2>{{$section['title']}}</h2><p>{{$section['body']}}</p><div class="grid four">@foreach($site['cards'] as $i=>$card)<article class="feature"><span class="stamp">{{mtcIcon(['compass','briefcase-business','calendar-days','shield-check'][$i]??'star')}}</span><h3>{{$card[0]}}</h3><p>{{$card[1]}}</p></article>@endforeach</div></section>
@elseif($key==='gallery'&&count($site['photos']))
@include('partials.gallery')
@elseif($key==='join')
<section class="wrap closer" id="join"><div><h2>{{$section['title']}}</h2><p>{{$section['body']}}</p></div><a class="btn big" href="{{$me?'/status':'/register'}}">{{$me?($me->state==='draft'?'كمّل بروفايلك':'افتح حسابك'):$site['cta']}} {{mtcIcon('arrow-left')}}</a></section>
@endif
@endforeach
@endif
@endsection
