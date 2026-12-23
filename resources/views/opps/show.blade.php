@extends('layout')
@section('title',$data['title'])
@section('content')
<div class="narrow stack">
<a href="/opportunities{{$me->is($owner)?'?mine=1':($sent?'?interested=1':'')}}">{{$me->is($owner)?'فرص أضفتها':($sent?'اهتماماتي':'الرجوع للفرص')}}</a>
<div class="panel stack">@include('partials.oppinfo')
@include('partials.opp-author',['author'=>$owner])
@if($row->state==='published')@include('partials.share-item',['type'=>'opportunity','id'=>$row->id,'shareLabel'=>'شارك الفرصة','owner'=>$me->is($owner)])@endif</div>
@if($me->state==='active')
@if($me->is($owner))
<div class="panel stack"><b>حالة الفرصة · {{stateLabel($row->state)}}</b>
@if($row->note)<div class="notice">ملاحظة الإدارة · {{$row->note}}</div>@endif
@if($row->state!=='closed')
@if($row->pending&&$row->published)<details><summary>{{$row->note?'آخر تعديل':'تعديل قيد المراجعة'}}</summary>@include('partials.oppinfo',['data'=>json_decode($row->pending,true)])</details>@endif
<div class="spread"><a class="btn outline" href="/opportunities/edit/{{$row->id}}">تعديل الفرصة</a>@include('partials.closeopp')</div>
@endif</div>
<h2>المهتمين بالفرصة · {{$interests->count()}}</h2>
@forelse($interests as $msg)
@php($person=$people[$msg->user_id])
<article class="panel stack"><a class="line" href="/people/{{$person->id}}">@include('partials.avatar') {{$person->name}}</a><p class="copy">{{$msg->message}}</p>
@if($msg->seen_version!=$row->published)<details><summary>النسخة وقت إبداء الاهتمام</summary>@include('partials.oppinfo',['data'=>json_decode($msg->seen_version,true)])</details>@endif
<a href="/people/{{$person->id}}?reason={{urlencode(Str::limit($data['title'],100))}}#connect">فتح البروفايل للتواصل</a>
@include('partials.report',['kind'=>'interest','target'=>$msg->id])</article>
@empty<p>هنا هتوصلك رسائل المهتمين.</p>@endforelse
@else
@if($sent)@unless(session('ok'))<div class="notice">بعتّ اهتمامك لصاحب الفرصة.</div>@endunless
@else<form class="panel stack" action="/opportunities/{{$row->id}}/interest" method="post">@csrf<input type="hidden" name="interest_form" value="1"><h2>مهتم بالفرصة</h2><p>صاحب الفرصة هيشوف رسالتك وبروفايلك ويقدر يبعت طلب تواصل منفصل.</p>
<label>رسالتك من غير بيانات اتصال<textarea @if(old('interest_form')&&$errors->has('message')) autofocus aria-invalid="true" aria-describedby="message-error" @endif name="message"  required minlength="5" maxlength="1000">{{old('interest_form')?old('message'):''}}</textarea></label>
@if(old('interest_form'))@error('message')<b id="message-error" class="field-error">{{$message}}</b>@enderror @endif<button>إرسال الاهتمام</button></form>@endif
@include('partials.report',['kind'=>'opportunity','target'=>$row->id])
@endif
@endif</div>
@endsection
