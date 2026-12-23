@php($data=$company->{$version})
<article class="panel co-detail">
<div class="co-cover">@if(!empty($data['cover']))<img alt="غلاف {{$data['name']}}" src="{{$company->mediaUrl($version,'cover')}}" loading="lazy">@endif</div>
<div class="co-content stack">
<div class="co-logo">@if(!empty($data['logo']))<img alt="لوجو {{$data['name']}}" src="{{$company->mediaUrl($version,'logo')}}" loading="lazy">@else{{mtcIcon('building-2')}}@endif</div>
<h2><bdi>{{$data['name']}}</bdi></h2>
@if(!empty($data['description']))<section><h3>عن الشركة</h3><p class="copy" dir="auto">{{$data['description']}}</p></section>@endif
<section><h3>التخصصات</h3>
<div class="chips">@foreach($data['specialties'] as $tag)<bdi class="tag">{{$tag}}</bdi>@endforeach</div>
</section>
@if(!empty($data['city'])||!empty($data['address'])||!empty($data['map']))
<section><h3>{{mtcIcon('map-pin')}} العنوان</h3>
<p><bdi>{{$data['city']??''}}</bdi>{{!empty($data['city'])&&!empty($data['address'])?' · ':''}}<bdi>{{$data['address']??''}}</bdi></p>
@if(!empty($data['map']))<a href="{{$data['map']}}" target="_blank" rel="noopener noreferrer nofollow">فتح الخريطة {{mtcIcon('arrow-up-left')}}</a>@endif</section>
@endif
@if(!empty($data['phone'])||!empty($data['whatsapp'])||!empty($data['email'])||!empty($data['website'])||$data['links'])
<section><h3>التواصل مع الشركة</h3>
<div class="co-contacts">
@if(!empty($data['phone']))<a href="tel:{{$data['phone']}}">{{mtcIcon('phone')}}<span>تليفون الشركة<bdi dir="ltr">{{$data['phone']}}</bdi></span></a>@endif
@if(!empty($data['whatsapp']))<a href="https://wa.me/{{ltrim($data['whatsapp'],'+')}}" rel="noopener noreferrer" target="_blank">{{mtcIcon('messages-square')}}<span>WhatsApp<bdi dir="ltr">{{$data['whatsapp']}}</bdi></span></a>@endif
@if(!empty($data['email']))<a href="mailto:{{$data['email']}}">{{mtcIcon('mail')}}<span>الإيميل<bdi dir="ltr">{{$data['email']}}</bdi></span></a>@endif
@if(!empty($data['website']))<a href="{{$data['website']}}" rel="noopener noreferrer nofollow" target="_blank">{{mtcIcon('globe')}}<span>الموقع الإلكتروني<bdi dir="ltr">{{parse_url($data['website'],PHP_URL_HOST)}}</bdi></span></a>@endif
@foreach($data['links'] as $link)
<a href="{{$link['url']}}" target="_blank" rel="noopener noreferrer nofollow">{{mtcIcon('arrow-up-left')}}<span dir="auto">{{$link['label']}}<bdi dir="ltr">{{parse_url($link['url'],PHP_URL_HOST)}}</bdi></span></a>
@endforeach
</div></section>
@endif
</div>
</article>
