@extends('layout')
@section('title','طلب الانضمام قيد المراجعة')
@push('head')
<link rel="stylesheet" href="/assets/profile.css?v=3">
<script src="/assets/profile.js?v=8" defer></script>
@endpush
@section('content')
<div class="narrow stack">
<section class="highlight stack compact">
<div class="line"><span class="stamp">{{mtcIcon('clock-3')}}</span><div>
<h1>طلبك قيد المراجعة</h1>
@if($me->p('submitted_at'))<small>تاريخ التقديم · {{startsOn($me->p('submitted_at'))}}</small>@endif
</div></div>
<p>{{ $me->p('public_on_approval') ? 'اخترت النشر العام. رابطك هيتفعّل تلقائيًا بعد قبول العضوية بالبيانات اللي حدّدتها.' : 'بعد الموافقة، بروفايلك هيظهر لأعضاء الموقع فقط.' }}</p>
<p>@if($me->p('submitted_at') && \Carbon\Carbon::parse($me->p('submitted_at'))->addDay()->isPast())
المراجعة عادة بتخلص خلال يوم. طلبك أخد وقت أطول ولسه مع الإدارة، ومش محتاج تقدّمه تاني.
@else
متوقع نرد عليك <strong>خلال يوم من تقديم الطلب</strong>.
@endif
هتلاقي قرار الإدارة في إشعارات المنصة، ولو فعّلت إشعارات الموبايل هيوصلك تنبيه كمان.</p>
<div class="row"><a class="btn" href="/alerts#device-notifications">{{mtcIcon('bell')}} إعدادات الإشعارات</a>
<a href="/status">تحديث حالة الطلب</a></div>
</section>
<form id="profile" class="panel editor-form stack" action="/status/profile" method="post" enctype="multipart/form-data">
@csrf
<input type="hidden" name="revision" value="{{$revision}}">
<div class="spread"><h2>كمّل بروفايلك وإنت مستني</h2><span class="tag" id="draft-label" role="status">اختياري</span></div>
<p>تقدر تغيّر صورتك ومهاراتك من غير ما تعيد تقديم الطلب. لو اخترت مشاركة الصورة أو المهارات، هتظهر آخر نسخة منها بعد القبول.</p>
<div class="line">@include('partials.avatar',['person'=>$me])
<label class="flex">الصورة الشخصية<input type="file" name="picture" accept="image/jpeg,image/png,image/webp"></label></div>
<small>JPG أو PNG أو WebP لحد 3 MB. لو سيبت الاختيار فاضي صورتك الحالية هتفضل زي ما هي.</small>
@if($skills->isNotEmpty())
<input type="hidden" name="edit_skills" value="1">
@php($selected=old('edit_skills')?(array)old('skill',[]):$me->p('skill',[]))
<section class="term-group stack compact">
<div class="spread"><h3>المهارات</h3><span class="tag gray term-count">{{count($selected)}} مهارات</span></div>
<input type="search" autocomplete="off" data-term-search aria-label="بحث في المهارات" placeholder="ابحث عن مهارة">
<div class="term-choices" dir="ltr">
@foreach($skills as $term)
<label data-alias="{{$term->alias}}"><input type="checkbox" name="skill[]" value="{{$term->id}}" @checked(in_array($term->id,$selected))><span>{{$term->label}}</span></label>
@endforeach
</div>
<small class="no-terms" hidden>مفيش مهارة بالاسم ده. جرّب كلمة تانية.</small>
</section>
@endif
<button type="submit">{{mtcIcon('circle-check')}} حفظ التعديلات</button>
</form>
<div class="spread"><a href="/alerts">كل الإشعارات</a><a href="/settings">إعدادات الحساب</a></div>
</div>
@endsection
