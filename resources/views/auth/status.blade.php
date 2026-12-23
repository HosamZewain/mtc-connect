@extends('layout')
@section('content')
<div class="panel auth stack"><span class="stamp">{{mtcIcon('shield-check')}}</span><h1>{{stateLabel($me->state)}}</h1>
<p>{{$me->review_note}}</p>
@if($me->state==='revise')<a class="btn" href="/profile">استكمال بيانات البروفايل</a>@endif
@if($me->state!=='suspended')<a class="btn soft" href="/alerts">الإشعارات</a>@endif
<a href="/settings">إعدادات الحساب</a></div>
@endsection
