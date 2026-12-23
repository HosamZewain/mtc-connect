@push('head')
<link rel="stylesheet" href="/assets/gallery-admin.css?v=1">
<script src="/assets/gallery-admin.js?v=1" defer></script>
@endpush
@php
$live=setting('site',siteDefaults());
$draft=setting('draft',$live);
$edit=$me->allowed('content');
$publish=$me->allowed('publishSite');
$changed=$live['photos']!==$draft['photos'] || ($live['photo_captions']??[])!==($draft['photo_captions']??[]) || $live['gallery']['visible']!==$draft['gallery']['visible'];
@endphp
<div class="spread">
<span class="tag {{$changed?'pending-note':'mint'}}">{{$changed?'تغييرات لسه ما اتنشرتش':'النسخة الحالية'}} · {{count($draft['photos'])}} صورة</span>
<div class="row"><a href="/admin/preview#gallery" target="_blank" rel="noopener">معاينة المسودة</a>
@if($live['gallery']['visible']&&count($live['photos']))<a href="/#gallery" target="_blank" rel="noopener">المعرض المنشور</a>@endif</div>
</div>
<form class="stack" action="/admin/gallery" method="post" enctype="multipart/form-data" id="gallery-form">@csrf
<input type="hidden" name="version" value="{{hash('sha256',json_encode([$live,$draft]))}}">
@if($edit)
<details class="panel stack" @if($errors->any() || !$draft['photos']) open @endif><summary>{{mtcIcon('upload')}} إضافة صور وإعدادات الظهور</summary>
<p>الصور والوصف هيظهروا للزوّار عند النشر. اختار صور مسموح بمشاركتها للعامة.</p>
<label class="gallery-upload">{{mtcIcon('upload')}} اختار صور من جهازك
<input id="gallery-files" type="file" name="photos[]" accept="image/png,image/jpeg,image/webp" multiple>
<small>حتى 10 صور في كل دفعة، 4 MB للصورة · JPG / PNG / WebP</small></label>
<input type="hidden" name="expected" id="gallery-count" value="0">
<small role="status" id="gallery-status">@if($errors->any())لو كنت اخترت صور، اختارها تاني قبل الحفظ.@endif</small>
<div id="gallery-selection" class="gallery-grid"></div>
<label>اسم اللقاء أو وصف الصور الجديدة (اختياري)<input name="caption" maxlength="120" value="{{old('caption')}}" placeholder="مثلاً لقاء روّاد الأعمال في المنصورة"></label>
<label class="check"><input type="checkbox" name="visible" value="1" @checked($draft['gallery']['visible'])>إظهار المعرض على الصفحة الرئيسية</label>
</details>
@else
<p>المعرض {{$draft['gallery']['visible']?'ظاهر عند النشر':'مخفي عند النشر'}}.</p>
@endif
<div class="panel admin-filters">
<label>بحث في صور المعرض<input type="search" data-search placeholder="وصف الصورة أو رقمها"></label>
<label>الوصف<select data-filter><option value="">الكل</option><option value="yes">بوصف</option><option value="no">بدون وصف</option></select></label>
<small data-count role="status"></small></div>
<div class="data-frame"><table class="data-grid" aria-label="صور المعرض"><thead><tr><th>الصورة</th><th>الوصف</th><th>الإجراء</th></tr></thead>
<tbody>
@foreach($draft['photos'] as $i=>$photo)
@php($caption=$draft['photo_captions'][$photo]??'')
<tr data-key="{{$i+1}} {{$caption}}" data-kind="{{$caption?'yes':'no'}}">
<td class="thumb"><a href="/admin/preview/{{basename($photo)}}?v={{imageVersion($photo)}}" target="_blank" rel="noopener"><img src="/admin/preview/{{basename($photo)}}?v={{imageVersion($photo)}}" alt="{{$caption?:'صورة '.($i+1)}}" loading="lazy"></a></td><td>
@if($edit)<input name="captions[{{$i}}]" aria-label="وصف الصورة {{$i+1}}" value="{{old('captions.'.$i,$caption)}}" maxlength="120">
@else<p>{{$caption}}</p>@endif</td>
<td>@if($edit)<label class="check"><input type="checkbox" name="remove[]" value="{{$i}}">إزالة من المعرض</label>
@else<a href="/admin/preview/{{basename($photo)}}" target="_blank" rel="noopener">معاينة</a>@endif</td>
</tr>
@endforeach
</tbody></table></div>
<div class="panel spread">
@if($edit)<button name="action" class="outline" value="save">حفظ كمسودة</button>@endif
@if($publish)<button name="action" value="{{$edit?'save_publish':'publish'}}" data-confirm="نشر تغييرات المعرض على الصفحة الرئيسية لكل الزوار؟">{{$edit?'حفظ ونشر المعرض':'نشر المعرض'}}</button>@endif
</div>
</form>
