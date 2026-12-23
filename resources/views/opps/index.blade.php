@extends('layout')
@section('title','الفرص')
@section('content')
<div class="stack">
<div class="spread"><h1>فرص المجتمع</h1>@if($me->state==='active')<a class="btn" href="/opportunities/edit">{{mtcIcon('plus')}} أضف فرصة</a>@endif</div>
@if($me->state==='active')
<nav class="row opp-tabs" aria-label="عرض الفرص">
@foreach([''=>'كل الفرص','mine'=>'فرص أضفتها','interested'=>'اهتماماتي'] as $key=>$label)
@php($selected=$key===($mine?'mine':($interested?'interested':'')))
<a href="/opportunities{{$key?'?'.$key.'=1':''}}" class="btn {{$selected?'':'outline'}}" @if($selected) aria-current="page" @endif>{{$label}}</a>
@endforeach
</nav>
@endif
<form class="panel row opp-search" role="search">
@if($mine||$interested)<input type="hidden" name="{{$mine?'mine':'interested'}}" value="1">@endif
<label class="flex">عنوان الفرصة<input type="search" name="q" maxlength="140" value="{{request('q')}}"></label>
<label class="flex">نوع الفرصة<select name="kind"><option value="">كل الأنواع</option>@foreach(config('mtc.kind_labels') as $kind=>$kindLabel)<option value="{{$kind}}" @selected(request('kind')===$kind)>{{$kindLabel}}</option>@endforeach</select></label>
<button>{{mtcIcon('search')}} بحث</button>
@if(request()->anyFilled(['q','kind']))<a href="{{request()->fullUrlWithoutQuery(['q','kind','page'])}}">مسح البحث</a>@endif</form>
@if($closed)<p class="muted">إجمالي الفرص اللي اهتميت بيها واتقفلت · {{$closed}}. تفاصيلها لم تعد متاحة.</p>@endif
<div class="grid two opp-grid">@forelse($opps as $row)@include('partials.opp')@empty<div class="empty wide">{{request()->anyFilled(['q','kind'])?'مفيش نتائج بالشروط دي.':($interested?'هنا هتلاقي الفرص المفتوحة اللي بعتّ فيها رسالة اهتمام.':'مفيش فرص هنا حاليًا.')}}</div>@endforelse</div>
@include('partials.pages',['paginator'=>$opps])</div>
@endsection
