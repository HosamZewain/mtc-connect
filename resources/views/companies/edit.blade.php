@extends('layout')
@section('title',$company?'تعديل شركة':'إضافة شركة')
@push('head')
<script defer src="/assets/companies.js?v=1"></script>
@endpush
@section('content')
<div class="co-shell stack">
<div class="spread"><h1>{{$company?'تعديل شركة':'إضافة شركة'}}</h1><a href="/companies?mine=1">شركات أضفتها</a></div>
<p>اكتب بيانات الشركة المسموح بعرضها للأعضاء. هنراجعها قبل ظهورها في الدليل.</p>
@if($company?->note)<p class="notice">ملاحظة الإدارة · {{$company->note}}</p>@endif
<form method="post" enctype="multipart/form-data" class="stack" id="company-editor">
@csrf
@if($company)<input type="hidden" name="revision" value="{{$company->revision}}">@endif
<section class="panel stack">
<h2>{{mtcIcon('building-2')}} بيانات الشركة</h2>
<label>اسم الشركة *<input dir="auto" name="name" required maxlength="120" value="{{old('name',$data['name']??'')}}"></label>
<label>التخصصات *<input name="specialties" dir="auto" required maxlength="600" placeholder="Software Development, AI, Digital Marketing" value="{{old('specialties',implode('، ',$data['specialties']??[]))}}">
<small>افصل بين التخصصات بفاصلة، لحد 20 تخصص.</small></label>
<label>نبذة عن الشركة<textarea name="description" rows="4" maxlength="2500" dir="auto" placeholder="بتعملوا إيه وإيه أهم المنتجات أو الخدمات؟">{{old('description',$data['description']??'')}}</textarea></label>
</section>
<section class="panel stack"><h2>{{mtcIcon('images')}} اللوجو وصورة الغلاف</h2>
@if($errors->any())<small class="field-error">لو كنت اخترت صور جديدة، اختارها تاني قبل الإرسال.</small>@endif
<div class="co-uploads">
@foreach(['logo'=>'لوجو الشركة','cover'=>'صورة الغلاف'] as $slot=>$title)
<div class="stack compact" data-upload>
<b>{{$title}}</b>
<div class="co-preview {{$slot==='logo'?'square':''}}">
@if(!empty($data[$slot]))
<img src="{{$company->mediaUrl($company->pending?'pending':'published',$slot)}}" alt="{{$title}}">
@else
<img hidden alt="{{$title}}">
@endif
<span>{{mtcIcon($slot==='logo'?'building-2':'images')}}</span>
</div>
<input type="file" name="{{$slot}}" aria-label="{{$title}}" accept="image/jpeg,image/png,image/webp" data-mb="{{$slot==='logo'?3:4}}">
<small>{{$slot==='logo'?'يفضّل صورة مربعة · حتى 3 MB':'يفضّل صورة عريضة · حتى 4 MB'}}</small>
@if(!empty($data[$slot]))<label class="check"><input type="checkbox" name="remove_{{$slot}}" value="1" @checked(old('remove_'.$slot))>إزالة الصورة الحالية</label>@endif
</div>
@endforeach
</div></section>
<section class="panel stack">
<h2>{{mtcIcon('map-pin')}} عنوان الشركة</h2>
<div class="grid two">
<label>المدينة<input name="city" maxlength="90" dir="auto" value="{{old('city',$data['city']??'')}}"></label>
<label>العنوان بالتفصيل<input name="address" dir="auto" maxlength="300" value="{{old('address',$data['address']??'')}}"></label>
</div>
<label>رابط الخريطة<input type="url" name="map" dir="ltr" placeholder="https://maps.app.goo.gl/…" maxlength="500" value="{{old('map',$data['map']??'')}}"></label>
</section>
<section class="panel stack">
<h2>{{mtcIcon('phone')}} بيانات التواصل</h2>
<div class="grid two">
@foreach(['phone'=>'تليفون الشركة','whatsapp'=>'WhatsApp'] as $key=>$label)
<label>{{$label}}<input type="tel" dir="ltr" maxlength="40" name="{{$key}}" value="{{old($key,$data[$key]??'')}}" @error($key) aria-invalid="true" @enderror></label>
@endforeach
</div>
<small>كود مصر بيتضاف تلقائيًا. لو الرقم دولي ابدأ بعلامة + أو 00.</small>
<div class="grid two">
<label>إيميل الشركة<input type="email" name="email" dir="ltr" maxlength="180" value="{{old('email',$data['email']??'')}}"></label>
<label>Website<input type="url" name="website" placeholder="https://…" dir="ltr" maxlength="500" value="{{old('website',$data['website']??'')}}"></label>
</div>
<h3>Social Links</h3>
<div class="stack compact" id="company-links">
@foreach((array)old('links',$data['links']??[[]]) as $index=>$item)
@include('companies.link')
@endforeach
</div>
<template id="company-links-tpl">@include('companies.link',['index'=>'__INDEX__','item'=>[]])</template>
<button type="button" class="soft" data-add="company-links">{{mtcIcon('plus')}} أضف رابط</button>
</section>
<div class="spread panel"><button type="submit">{{mtcIcon('send')}} إرسال للمراجعة</button>
<a href="{{$company?'/companies/'.$company->id:'/companies'}}">إلغاء</a></div>
</form>
</div>
@endsection
