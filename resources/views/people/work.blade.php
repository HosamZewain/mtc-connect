@extends('layout')
@section('title','نماذج الأعمال')
@section('content')
<div class="narrow stack">
<div class="spread"><h1>نماذج الأعمال</h1><a href="/people/{{$me->id}}#work">رجوع للبروفايل</a></div>
<form class="panel stack" action="/profile/work{{$edit?'/'.$edit->id:''}}" method="post" enctype="multipart/form-data">
@csrf
<h2>{{$edit?'تعديل العمل':'أضف عمل جديد'}}</h2>
@if($edit)
<input type="hidden" name="revision" value="{{$edit->revision}}">
<img class="eventcover" src="/people/{{$me->id}}/work/{{$edit->id}}?v={{imageVersion($edit->image)}}" alt="{{$edit->title}}">
@endif
<label>عنوان العمل<input name="title" required maxlength="120" dir="auto" value="{{old('title',$edit?->title)}}"></label>
<label>صورة العمل<input type="file" name="image" accept="image/png,image/jpeg,image/webp" @required(!$edit)>
<small>صورة أفقية حتى 4 MB · JPG أو PNG أو WebP @if($edit) · سيبها فاضية للاحتفاظ بالصورة الحالية @endif</small></label>
<label>رابط العمل (اختياري)<input type="url" dir="ltr" placeholder="https://…" name="url" maxlength="500" value="{{old('url',$edit?->url)}}"></label>
<label>مين يشوف العمل؟
<select name="access">@foreach(config('mtc.audience') as $access=>$label)<option value="{{$access}}" @selected(old('access',$edit?->access??'members')===$access)>{{$label}}</option>@endforeach</select></label>
@if(in_array('works', $me->share_fields??[], true))
<p class="notice">الأعمال المتاحة للأعضاء هتظهر كمان على رابطك العام. <a href="/settings#sharing">تعديل المشاركة العامة</a></p>
@endif
<small>التغييرات بتظهر فور الحفظ حسب الخصوصية اللي اخترتها. تقدر تضيف لحد ١٢ عمل.</small>
<div class="row"><button>{{mtcIcon('circle-check')}} حفظ العمل</button>@if($edit)<a href="/profile/work">إلغاء التعديل</a>@endif</div>
</form>
@foreach($works as $item)
<article class="panel stack compact">
<img loading="lazy" class="eventcover" src="/people/{{$me->id}}/work/{{$item->id}}?v={{imageVersion($item->image)}}" alt="{{$item->title}}">
<div class="spread"><h3 dir="auto">{{$item->title}}</h3><span class="tag">{{audienceName($item->access)}}</span></div>
<form class="spread" method="post" action="/profile/work/{{$item->id}}" data-confirm="حذف العمل وصورته من بروفايلك؟">@csrf
<input type="hidden" name="revision" value="{{$item->revision}}">
<a class="textlink" href="/profile/work/{{$item->id}}">{{mtcIcon('pencil')}} تعديل</a>
<button class="plain danger" name="action" value="delete">{{mtcIcon('trash-2')}} حذف</button></form>
</article>
@endforeach
</div>
@endsection
