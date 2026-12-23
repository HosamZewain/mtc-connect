@extends('admin.shell')
@section('title',$nav[$page][0])
@if($page==='dashboard')
@push('head')
<link rel="stylesheet" href="/assets/admin-dashboard.css?v=2">
@endpush
@elseif($page==='members')
@push('head')
<link rel="stylesheet" href="/assets/admin-members.css?v=1">
<script defer src="/assets/admin-members.js?v=1"></script>
@endpush
@endif
@section('content')
@if($table)@include('admin.filters')@endif
@include('admin.'.$page)
@if($rows)
@if(!$rows->count() && $page!=='members')
<div class="empty">مفيش نتائج هنا حاليًا. @if(request()->query())<a href="/admin/{{$page}}">عرض الكل</a>@endif</div>
@endif
@include('admin.pages')
@endif
@endsection
