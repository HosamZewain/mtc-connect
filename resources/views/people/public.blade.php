@extends('layout')
@push('head')
<link rel="stylesheet" href="/assets/member.css?v=5">
@endpush
@section('content')
@php($labels=\App\Support\PublicProfile::LABELS)
<div class="member-page stack narrow">
<section class="panel identity">
@if(isset($profile['cover']))<img src="{{$profile['cover']}}" class="member-cover" alt="">@else<div class="member-cover public-fallback"></div>@endif
<div class="identity-content stack">
<div class="portrait-row">
@if(isset($profile['picture']))<img class="avatar" src="{{$profile['picture']}}" alt="صورة العضو">@else<span class="avatar">MTC</span>@endif
<span class="tag mint">عضو في المجتمع</span>
</div>
<div class="name-row"><h1><bdi>{{$profile['name']??'عضو في MTC Connect'}}</bdi></h1></div>
<dl class="member-facts">
@foreach(['role','city','years','joined','time'] as $key)
@if(isset($profile[$key]))<div><dt>{{$labels[$key]}}</dt><dd><bdi>{{$profile[$key]}}</bdi></dd></div>@endif
@endforeach
</dl>
@if(isset($profile['bio']))<div class="member-bio"><h2>نبذة عني</h2><p dir="auto" class="copy">{{$profile['bio']}}</p></div>@endif
@foreach(['badges','field','specialty','skill','industry'] as $key)
@if(!empty($profile[$key]))<h2>{{$labels[$key]}}</h2><div class="chips">@foreach($profile[$key] as $value)<bdi class="tag gray">{{$value}}</bdi>@endforeach</div>@endif
@endforeach
@foreach(['offer','need'] as $side)
@if(isset($profile[$side]) && $profile[$side]->isNotEmpty())
<section class="cooperation {{$side}}"><h2>{{$labels[$side]}}</h2>
@foreach($profile[$side] as $item)<article>
<bdi>{{config('mtc.kind_labels')[$item->kind]??$item->kind}}</bdi>
@if($item->payment)<span class="tag gray">{{payName($item->payment)}}</span>@endif
<p dir="auto" class="copy">{{$item->description}}</p></article>@endforeach
</section>
@endif
@endforeach
@if($profile['links'])<div class="row">@foreach($profile['links'] as $link)<a class="btn soft" href="{{$link['url']}}" rel="ugc nofollow noreferrer noopener" target="_blank"><bdi>{{$link['label']}}</bdi> {{mtcIcon('arrow-up-left')}}</a>@endforeach</div>@endif
@include('partials.share')
</div>
</section>
<a class="btn" href="{{$me?'/':'/register'}}">{{$me?'الصفحة الرئيسية':'انضم لمجتمع المنصورة للتكنولوجيا'}} {{mtcIcon('arrow-left')}}</a>
</div>
@endsection
