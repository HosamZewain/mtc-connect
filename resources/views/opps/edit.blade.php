@extends('layout')
@section('title','تقديم فرصة')
@section('content')
<form class="narrow panel stack" method="post">@csrf<h1>{{$row?'تعديل الفرصة':'أضف فرصة'}}</h1>
<p>الإدارة هتراجع الفرصة قبل نشرها. لو بتعدّل فرصة منشورة، النسخة الحالية هتفضل ظاهرة لحد الموافقة.</p>
@if($row?->note)<div class="notice">{{$row->note}}</div>@endif
<label>عنوان الفرصة<input name="title" required maxlength="140" value="{{old('title',$data['title']??'')}}"></label>
<div class="grid two">
<label>النوع<select name="kind">@foreach(config('mtc.kind_labels') as $kind=>$kindLabel)<option value="{{$kind}}" @selected(old('kind',$data['kind']??'')===$kind)>{{$kindLabel}}</option>@endforeach</select></label>
<label>نوع المقابل<select name="payment" required><option value="">اختار المقابل</option>@foreach(config('mtc.payments') as $k=>$txt)<option value="{{$k}}" @selected(old('payment',$data['payment']??'')===$k)>{{$txt}}</option>@endforeach</select></label></div>
<label>التفاصيل المطلوبة<textarea required name="description" minlength="10" maxlength="3000" rows="7">{{old('description',$data['description']??'')}}</textarea></label>
<label>المهارات المطلوبة<input name="skills" maxlength="200" value="{{old('skills',$data['skills']??'')}}"></label>
<label>المكان أو طريقة التعاون<input name="place" placeholder="المنصورة أو عن بُعد" maxlength="120" value="{{old('place',$data['place']??'')}}"></label>
<p>سيب بيانات الاتصال لطلب التواصل بعد القبول.</p>
<button>إرسال للمراجعة</button></form>
@endsection
