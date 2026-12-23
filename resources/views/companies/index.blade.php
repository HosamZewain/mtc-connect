@extends('layout')
@section('title','دليل الشركات')
@section('content')
<div class="stack directory-companies">
<header class="spread"><div><h1>دليل الشركات</h1><p>اكتشف شركات المجتمع وتواصل معاها مباشرة.</p></div>
@if($me->state==='active')<a href="/companies/edit" class="btn">{{mtcIcon('plus')}} أضف شركة</a>@endif</header>
@if($me->state==='active')
<nav class="row company-tabs" aria-label="عرض الشركات">
<a href="/companies" @unless($mine) aria-current="page" @endunless>كل الشركات</a>
<a href="/companies?mine=1" @if($mine) aria-current="page" @endif>شركات أضفتها</a>
@if($me->allowed('reviewCompanies'))<a href="/admin/companies" class="review-shortcut">{{mtcIcon('shield-check')}} مراجعة الشركات</a>@endif
</nav>
@endif
<form role="search" class="panel company-search">
@if($mine)<input type="hidden" name="mine" value="1">@endif
<label>ابحث في الدليل<input dir="auto" type="search" name="q" maxlength="120" value="{{request('q')}}" placeholder="اسم الشركة أو مجال عملها"></label>
<label>المدينة<input dir="auto" name="city" maxlength="90" value="{{request('city')}}" placeholder="كل المدن"></label>
<label>التخصص<input dir="auto" name="specialty" maxlength="80" value="{{request('specialty')}}" placeholder="مثلاً Software"></label>
<button>{{mtcIcon('search')}} بحث</button>
</form>
@if(request()->anyFilled(['q','city','specialty']))
<div class="spread"><span class="tag">{{$companies->total()}} نتيجة</span><a href="/companies{{$mine?'?mine=1':''}}">مسح البحث</a></div>
@endif
@if($companies->count())
<div class="grid three company-list">
@foreach($companies as $company)
@include('companies.card',['version'=>$mine && $company->pending?'pending':'published'])
@endforeach
</div>
@include('partials.pages',['paginator'=>$companies])
@else
<section class="panel company-empty">
<div class="co-emblem">{{mtcIcon('building-2')}}</div>
@if(request()->anyFilled(['q','city','specialty']))
<h2>مفيش شركات مطابقة للبحث</h2><p>جرّب اسم تاني أو شيل فلتر من فلاتر البحث.</p>
@elseif($me->state!=='active')
<h2>لسه مفيش شركات منشورة.</h2>
@else
<h2>{{$mine?'لسه ما أضفتش شركات':'عرّف المجتمع بشركتك'}}</h2>
<p>ضيف التخصصات ووسائل التواصل. الشركة هتظهر للأعضاء بعد موافقة الإدارة.</p>
<a class="btn soft" href="/companies/edit">{{mtcIcon('plus')}} أضف شركة</a>
@endif
</section>
@endif
</div>
@endsection
