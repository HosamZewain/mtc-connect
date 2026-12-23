@extends('admin.shell')
@section('title','تحرير المناسبة')
@section('content')
<a href="/admin/events">رجوع للمناسبات</a>
<form method="post" class="panel narrow stack" enctype="multipart/form-data">@csrf<h1>{{$event?'تعديل المناسبة':'مناسبة جديدة'}}</h1>
<label>اسم المناسبة<input required name="title" value="{{old('title',$event?->title)}}" maxlength="140"></label>
<label>وصف اللقاء والأجندة<textarea required name="description" rows="6" maxlength="5000">{{old('description',$event?->description)}}</textarea></label>
<label>مكان اللقاء<input name="place" required maxlength="200" value="{{old('place',$event?->place)}}"></label>
<div class="grid two">@foreach(['starts'=>'البداية','ends'=>'النهاية'] as $k=>$label)<label>{{$label}} بتوقيت القاهرة<input type="datetime-local" name="{{$k}}" required value="{{old($k,$event?date('Y-m-d\\TH:i',strtotime($event->$k)):'')}}"></label>@endforeach</div>
<div class="stack">
<label>صورة الغلاف <input type="file" name="cover" id="event-file" accept="image/png,image/jpeg,image/webp" aria-describedby="cover-info"></label>
<input type="hidden" name="cover_selected" value="{{old('cover_selected')==='1'?'1':'0'}}">
<small id="cover-info" role="status">JPG / PNG / WebP · حتى 4 MB</small>
@if(old('cover_selected')==='1')<div class="notice error" id="cover-retry">اختار الصورة تاني قبل الحفظ. <button type="button" class="plain" id="cover-skip">متابعة من غير تغيير الغلاف</button></div>@endif
<img id="event-preview" class="eventcover full-cover" alt="معاينة الغلاف" @if($event?->cover) src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}" @else hidden @endif>
</div>
<script defer src="/assets/event-cover.js?v=1"></script>
@if($me->allowed('publishEvent'))
<input type="hidden" name="preview_control" value="1">
<label class="check"><input type="checkbox" name="public_preview" value="1" @checked(old('preview_control')?old('public_preview'):$event?->public_preview)>عرض المناسبة للزوار بعد النشر وحتى نهاية اللقاء</label>
<small>الاسم والتاريخ والغلاف بيظهروا على الرئيسية، ومعاهم المكان في رابط المشاركة وصورته. التفاصيل والتسجيل وقائمة الحضور للأعضاء بس.</small>
@endif
<details @if($event?->capacity) open @endif><summary>لو المكان ليه حد أقصى للحضور</summary><label>السعة الاختيارية<input type="number" name="capacity" min="1" max="20000" value="{{old('capacity',$event?->capacity)}}"></label><small>سيبها فاضية للتسجيل المباشر من غير حد. لو حددت عدد، هيظهر الانتظار لما العدد يكتمل.</small></details>
<button>{{$event?->state==='published'?'تحديث المناسبة المنشورة':'حفظ المسودة ومعاينتها'}}</button></form>
@endsection
