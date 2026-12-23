<section class="wrap publicsection" id="gallery"><h2>{{$section['title']}}</h2><p>{{$section['body']}}</p>
<div class="photo-wall">
@foreach($site['photos'] as $photo)
@php($src=isset($preview)?'/admin/preview/'.basename($photo).'?v='.imageVersion($photo):'/'.$photo)
<a href="{{$src}}" class="photo-tile"><img src="{{$src}}" loading="lazy" alt="{{$site['photo_captions'][$photo]??'من لقاءات مجتمع المنصورة للتكنولوجيا · صورة '.$loop->iteration}}"><span>{{mtcIcon('eye')}} {{$site['photo_captions'][$photo]??'عرض الصورة'}}</span></a>
@endforeach
</div>
<dialog id="photo-viewer" aria-label="معرض صور اللقاءات">
<div class="spread"><span aria-live="polite"></span><button type="button" class="plain" data-close>إغلاق ×</button></div>
<img alt="من لقاءات المجتمع">
@if(count($site['photos'])>1)<div class="spread"><button type="button" class="soft" data-step="-1">السابق</button><button type="button" class="soft" data-step="1">التالي</button></div>@endif
</dialog>
<script src="/assets/gallery.js?v=2" defer></script>
</section>
