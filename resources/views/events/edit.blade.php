@extends('admin.shell')
@section('title','تحرير المناسبة')
@section('content')
<a href="/admin/events">رجوع للمناسبات</a>
<form method="post" class="panel narrow stack" enctype="multipart/form-data">@csrf<h1>{{$event?'تعديل المناسبة':'مناسبة جديدة'}}</h1>
<label>اسم المناسبة<input required name="title" value="{{old('title',$event?->title)}}" maxlength="140"></label>
<label>وصف وتفاصيل اللقاء<textarea required name="description" rows="4" maxlength="5000">{{old('description',$event?->description)}}</textarea></label>
<div>
<label for="event-agenda">أجندة اليوم (اختياري)</label>
<small id="agenda-format">اكتب الوقت، وبعده علامة | وعنوان الفقرة. اكتب تفاصيلها في السطر اللي بعده. سيب الخانة فاضية لو مفيش أجندة.</small>
<textarea id="event-agenda" name="agenda" rows="8" maxlength="5000" aria-describedby="agenda-format" placeholder="٤:٠٠ | التعارف&#10;كل فريق يتعرّف على بعضه.&#10;&#10;٤:١٥ | بداية النقاش">{{old('agenda',$event?->agenda)}}</textarea>
</div>
<label>مكان اللقاء<input name="place" required maxlength="200" value="{{old('place',$event?->place)}}"></label>
<div>
<label for="event-map-url">رابط اللوكيشن على الخريطة (اختياري)</label>
<input id="event-map-url" name="map_url" type="url" dir="ltr" maxlength="4096" placeholder="https://maps.app.goo.gl/…" value="{{ old('map_url', $event?->map_url) }}" aria-describedby="event-map-hint">
<small id="event-map-hint">الصق رابط المشاركة من الخريطة عشان يفتح لما حد يضغط على عنوان المكان.</small>
</div>
<div class="grid two">@foreach(['starts'=>'البداية','ends'=>'النهاية'] as $k=>$label)<label>{{$label}} بتوقيت القاهرة<input type="datetime-local" name="{{$k}}" required value="{{old($k,$event?date('Y-m-d\\TH:i',strtotime($event->$k)):'')}}"></label>@endforeach</div>
<div class="stack">
<small>لو اللقاء خلص، اختار تاريخه الأصلي. هيظهر في اللقاءات السابقة والتسجيل هيكون مقفول.</small>
<details @if($event && now()->gte($event->ends) || old('actual_attendance') || old('gallery_photos')) open @endif>
<summary>توثيق لقاء سابق</summary>
<div class="stack compact">
<label>عدد الحضور الفعلي (اختياري)<input type="number" name="actual_attendance" min="0" max="1000000" value="{{ old('actual_attendance', $event?->actual_attendance) }}"></label>
<small>سيبه فاضي لو العدد مش مؤكد. العدد ده مستقل عن التسجيلات.</small>
@if($gallery)
<strong>صور اللقاء من المعرض المنشور</strong>
<small>أول صورة هتظهر كغلاف لو مرفعتش غلاف منفصل.</small>
<input type="hidden" name="gallery_control" value="1">
<div class="grid three">
@foreach($gallery as $photo)
<label class="stack compact">
<img class="eventcover" src="/{{ $photo }}" alt="" loading="lazy">
<span><input type="checkbox" name="gallery_photos[]" value="{{ $photo }}" @checked(in_array($photo, old('gallery_control') ? (array) old('gallery_photos', []) : json_decode($event?->gallery_photos ?? '[]', true), true))> صورة {{ $loop->iteration }}</span>
</label>
@endforeach
</div>
@endif
</div>
</details>
<label>صورة الغلاف <input type="file" name="cover" id="event-file" accept="image/png,image/jpeg,image/webp" aria-describedby="cover-info"></label>
<input type="hidden" name="cover_selected" value="{{old('cover_selected')==='1'?'1':'0'}}">
<small id="cover-info" role="status">JPG / PNG / WebP · حتى 4 MB</small>
@if(old('cover_selected')==='1')<div class="notice error" id="cover-retry">اختار الصورة تاني قبل الحفظ. <button type="button" class="plain" id="cover-skip">متابعة من غير تغيير الغلاف</button></div>@endif
<img id="event-preview" class="eventcover full-cover" alt="معاينة الغلاف" @if($event?->cover) src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}" @else hidden @endif>
</div>
<script defer src="/assets/event-cover.js?v=1"></script>
<small>كل مناسبة منشورة متاحة للجميع بمكانها وتفاصيلها وغلافها. تسجيل الحضور وأسماء المؤكّدين للمسجّلين فقط.</small>
@if($me->allowed('publishEvent'))
<input type="hidden" name="preview_control" value="1">
<label class="check"><input type="checkbox" name="public_preview" value="1" @checked(old('preview_control')?old('public_preview'):$event?->public_preview)>عرض اسم المناسبة وتاريخها وغلافها للزوار على الرئيسية بعد النشر وحتى نهاية اللقاء</label>
@endif
<details @if($event?->capacity) open @endif><summary>لو المكان ليه حد أقصى للحضور</summary><label>السعة الاختيارية<input type="number" name="capacity" min="1" max="20000" value="{{old('capacity',$event?->capacity)}}"></label><small>سيبها فاضية للتسجيل المباشر من غير حد. لو حددت عدد، هيظهر الانتظار لما العدد يكتمل.</small></details>
<button>{{$event?->state==='published'?'تحديث المناسبة المنشورة':'حفظ المسودة ومعاينتها'}}</button></form>
@endsection
