@extends('layout')
@section('title','دليل الأعضاء')
@push('head')
<link rel="stylesheet" href="/assets/directory.css?v=1">
@endpush
@section('content')
<div class="directory-title"><h1>دليل الأعضاء</h1><span class="tag">{{$people->total()}} {{in_array($people->total(),range(3,10))?'نتائج':'نتيجة'}}</span></div>
@if($me->hidden)
<p class="notice">بروفايلك مخفي من الدليل. <a href="/settings">إعدادات الظهور</a></p>
@endif
<div class="directory-tools">
<form class="directory-search" method="get" role="search">
    <div class="directory-query">
        <input id="member-search" type="search" name="q" maxlength="100" aria-label="ابحث في الدليل" placeholder="اسم، مهنة، مهارة أو خدمة" value="{{request('q')}}">
        <button aria-label="بحث">{{mtcIcon('search')}} <span>بحث</span></button>
    </div>
    <details @if($errors->any()) open @endif>
    <summary>{{mtcIcon('list-filter')}} الفلاتر @if($filters)({{count($filters)}})@endif</summary>
    <div class="grid four">
@foreach(config('mtc.categories') as $key=>$label)<label>{{$label}}<select name="{{$key}}"><option value="">الكل</option>@foreach($terms->get($key,[]) as $item)<option value="{{$item->id}}" @selected(request($key)==$item->id)>{{$item->label}}</option>@endforeach</select></label>@endforeach
<label>المدينة<input name="city" value="{{request('city')}}"></label>
<label>الخبرة من (سنة)<input name="min" min="0" type="number" value="{{request('min')}}"></label>
<label>الخبرة إلى (سنة)<input name="max" min="0" type="number" value="{{request('max')}}"></label>
@foreach(['side'=>['العضو',['offer'=>'بيقدّم','need'=>'بيدوّر على']],'kind'=>['نوع التعاون',config('mtc.kind_labels')],'payment'=>['المقابل',config('mtc.payments')]] as $key=>[$label,$opts])
<label>{{$label}}<select name="{{$key}}"><option value="">الكل</option>@foreach($opts as $key2=>$opt)<option value="{{$key2}}" @selected(request($key)===$key2)>{{$opt}}</option>@endforeach</select></label>
@endforeach</div><div class="row gap"><button>تطبيق الفلاتر</button><a href="{{url('/people').'?'.http_build_query(request()->only('q'))}}">إزالة الفلاتر</a></div></details></form>
<form class="directory-sort" action="/people" method="get">
@foreach(request()->only(['q', ...array_keys($filters)]) as $key=>$value)
@if(filled($value))<input type="hidden" name="{{$key}}" value="{{$value}}">@endif
@endforeach
<label for="member-sort">الترتيب</label>
<select id="member-sort" name="sort">
@foreach($sorts as $key=>$label)
<option value="{{$key}}" @selected($key===$sort)>{{$label}}</option>
@endforeach
</select>
<button class="soft" type="submit">تطبيق</button>
</form>
</div>
@if($filters||request()->filled('q'))<div class="chips directory-active"><a href="/people">مسح الكل</a>@foreach($filters as $field=>$caption)
<a class="tag" aria-label="إزالة فلتر {{$caption}}" href="{{request()->fullUrlWithoutQuery([$field,'page'])}}"><bdi>{{$caption}}</bdi> ×</a>
@endforeach</div>@endif
<div class="grid three gap people-grid">@forelse($people as $person)@include('partials.person')@empty
<section class="panel stack compact wide member-suggestions" aria-label="نتيجة البحث">
@if(request()->filled('q')||$filters)
<h2>مفيش نتائج بالشروط دي</h2>
@if($suggestions)
<p>جرّب التخصصات والمهارات دي</p>
<div class="chips">
@foreach($suggestions as $label)
<a class="tag" href="/people?{{http_build_query(['q'=>$label]+request()->only(array_keys($filters)))}}">{{mtcIcon('search')}} <bdi>{{$label}}</bdi></a>
@endforeach
</div>
@else
<p>جرّب كلمة تانية@if($filters) أو شيل فلتر من الفلاتر اللي فوق@endif.</p>
@endif
@if($filters)<a href="/people?{{http_build_query(request()->only('q'))}}">جرّب من غير فلاتر</a>@endif
<a href="/people">عرض كل الأعضاء</a>
@else
<p>لسه مفيش بروفايلات ظاهرة في الدليل.</p>
@endif
</section>
@endforelse</div>{{$people->links()}}
@endsection
