@php
$isPublic=\App\Support\SharedItem::card($type,$id)!==null;
$visible=['event'=>'','company'=>'الاسم واللوجو والتخصصات والمدينة','opportunity'=>'العنوان والنوع والمقابل والمكان'][$type];
@endphp
<div class="stack compact">
@include('partials.share',['shareUrl'=>\App\Support\SharedItem::url($type,$id)])
@if($owner??false)
<form method="post" action="/share/{{$type}}/{{$id}}" class="stack compact">@csrf
<small>{{$isPublic?'أي حد معاه الرابط بيشوف '.$visible.'. باقي البيانات للأعضاء بس.':'اللي مش عضو بيشوف كارت عام من غير تفاصيل. لو فعّلت العرض، هيشوف '.$visible.' بس.'}}</small>
<div><button class="plain" name="public" value="{{$isPublic?0:1}}">{{mtcIcon($isPublic?'lock-keyhole':'eye')}} {{$isPublic?'إخفاء التفاصيل عن غير الأعضاء':'إظهار التفاصيل لغير الأعضاء'}}</button></div>
</form>
@elseif(!$isPublic)
<small>اللي مش عضو هيشوف كارت عام من غير تفاصيل لحد ما يسجّل دخوله.</small>
@endif
</div>
