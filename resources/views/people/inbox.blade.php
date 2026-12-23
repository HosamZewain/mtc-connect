@extends('layout')
@section('title','طلبات التواصل')
@section('content')
<div class="narrow stack"><div class="spread"><h1>التواصل</h1><a class="btn" href="/people">تصفّح الدليل</a></div>
@foreach(['in'=>'طلبات واردة','out'=>'طلبات صادرة','connections'=>'جهات اتصالي'] as $type=>$title)
<h2>{{$title}}</h2>
@forelse($rows->filter(fn($c)=>$others->has($c->sender===$u->id?$c->recipient:$c->sender)&&($c->state==='accepted'?'connections':($c->sender===$u->id?'out':'in'))===$type) as $c)
@php($person=$others[$c->sender===$u->id?$c->recipient:$c->sender])
<div class="panel stack"><a class="line" href="/people/{{$person->id}}">@include('partials.avatar')<b>{{$person->name}}</b></a><b>{{$c->reason}}</b><p class="copy">{{$c->message}}</p>
<form method="post" action="/connections/{{$c->id}}" class="stack">@csrf
@if($type==='in')@include('partials.disclosure')<div class="row"><button name="action" value="accepted">قبول التواصل</button><button class="outline" name="action" value="declined">اعتذار</button></div>
@elseif($type==='out')<small>لو سحبت الطلب مش هتقدر تعيده لنفس الشخص لمدة ٣٠ يوم.</small>
<details><summary>سحب الطلب</summary><p>متأكد؟ هتقدر تبعت تاني بعد ٣٠ يوم من السحب.</p><div class="row"><button type="button" class="outline" data-keep>احتفظ بالطلب</button><button name="action" value="withdrawn" class="danger">تأكيد السحب</button></div></details>
@else<div class="row"><a class="btn soft" href="/people/{{$person->id}}">عرض بيانات التواصل</a><button class="plain danger" data-confirm="متأكد من إنهاء الاتصال؟ بيانات التواصل هتختفي." name="action" value="ended">إنهاء الاتصال</button></div>@endif
</form>
@if($type==='in')@include('partials.report',['kind'=>'connection','target'=>$c->id])@endif</div>
@empty<p class="muted">مفيش عناصر هنا حاليًا.</p>@endforelse
@endforeach</div>
@endsection
