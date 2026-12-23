@php($data=$company->{$version})
<a class="panel co-card" href="/companies/{{$company->id}}">
<div class="co-cover">@if(!empty($data['cover']))<img loading="lazy" alt="" src="{{$company->mediaUrl($version,'cover')}}">@endif</div>
<div class="co-content stack compact">
<div class="spread">
<div class="co-logo">@if(!empty($data['logo']))<img src="{{$company->mediaUrl($version,'logo')}}" alt="" loading="lazy">@else{{mtcIcon('building-2')}}@endif</div>
@if($mine)<span class="tag {{ $company->state==='published'?'mint':'pending-note' }}">{{$company->statusLabel()}}</span>@endif
</div>
<h2><bdi>{{$data['name']}}</bdi></h2>
@if(!empty($data['city']))<p class="line">{{mtcIcon('map-pin')}} <bdi>{{$data['city']}}</bdi></p>@endif
<div class="chips">@foreach(array_slice($data['specialties'],0,4) as $tag)<bdi class="tag gray">{{$tag}}</bdi>@endforeach
@if(count($data['specialties'])>4)<bdi class="tag">+{{count($data['specialties'])-4}}</bdi>@endif</div>
@if(!empty($data['description']))<p class="co-summary" dir="auto">{{$data['description']}}</p>@endif
<span class="textlink">{{$mine?'تفاصيل الطلب':'عرض الشركة'}} {{mtcIcon('arrow-left')}}</span>
</div></a>
