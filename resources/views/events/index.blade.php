@extends('layout')
@section('title','المناسبات')
@section('content')
<div class="stack"><div class="spread"><h1>مناسبات المجتمع</h1>@if($me->allowed('editEvent'))<a class="btn" href="/admin/events/edit">إنشاء مناسبة</a>@endif</div>
<div class="grid three">@forelse($events as $event)@include('partials.event')@empty<div class="empty">مفيش مناسبات منشورة لسه.</div>@endforelse</div>
@include('partials.pages',['paginator'=>$events])</div>
@endsection
