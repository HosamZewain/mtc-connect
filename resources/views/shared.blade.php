@extends('layout')
@section('content')
<section class="narrow panel stack">
<img class="eventcover full-cover" src="{{$image}}" width="1200" height="630" alt="">
<h1><bdi>{{$title}}</bdi></h1>
@forelse($facts as $icon=>$fact)<div class="line">{{mtcIcon($icon)}} <bdi>{{$fact}}</bdi></div>
@empty<p>{{$summary}}</p>@endforelse
<div class="row">
<a class="btn" href="{{$memberUrl}}">{{['event'=>$facts?'سجّل دخولك وأكّد حضورك':'سجّل دخولك وشوف المناسبة','company'=>'سجّل دخولك وشوف الشركة','opportunity'=>'سجّل دخولك وشوف الفرصة'][$type]}} {{mtcIcon('arrow-left')}}</a>
@guest<a class="btn soft" href="/register">انضم للمجتمع</a>@endguest
</div>
</section>
@endsection
