@extends('layout')
@section('title','المناسبات')
@section('content')
<div class="stack"><div class="spread"><h1>مناسبات المجتمع</h1>@if($me?->allowed('editEvent'))<a class="btn" href="/admin/events/edit">إنشاء مناسبة</a>@endif</div>
@php
    [$previous, $upcoming] = $events->getCollection()->partition(fn ($event) => now()->gte($event->ends));
@endphp
@foreach(['اللقاءات القادمة' => $upcoming, 'اللقاءات السابقة' => $previous] as $heading => $group)
    @if($group->isNotEmpty())
        <section class="stack">
            <h2>{{ $heading }}</h2>
            <div class="grid three event-grid">
                @foreach($group as $event)
                    @include('partials.event')
                @endforeach
            </div>
        </section>
    @endif
@endforeach
@if($events->isEmpty())<div class="empty">مفيش مناسبات منشورة لسه.</div>@endif
@include('partials.pages',['paginator'=>$events])</div>
@endsection
