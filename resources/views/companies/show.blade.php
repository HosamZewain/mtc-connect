@extends('layout')
@section('title',($own && $company->pending?$company->pending:$company->published)['name'])
@section('content')
<div class="stack co-shell">
<div class="spread"><a class="textlink" href="/companies{{$own?'?mine=1':''}}">{{mtcIcon('arrow-right')}} {{$own?'شركات أضفتها':'دليل الشركات'}}</a>
@if($own)<a class="btn soft" href="/companies/edit/{{$company->id}}">{{mtcIcon('pencil')}} تعديل الشركة</a>@endif</div>
<h1 class="screen">تفاصيل الشركة</h1>
@if($own)
<section class="panel stack compact">
<div class="spread"><b>حالة الطلب</b><span class="tag">{{$company->statusLabel()}}</span></div>
@if($company->note)<p>ملاحظة الإدارة · {{$company->note}}</p>@endif
@if($company->pending && $company->published)<p>الأعضاء بيشوفوا النسخة المعتمدة لحد الموافقة على التعديلات.</p>
@elseif($company->pending)<p>البيانات دي لسه مش ظاهرة في الدليل.</p>@endif
</section>
@endif
@if($own && $company->pending)
@include('companies.info',['version'=>'pending'])
@if($company->published)<details><summary>عرض النسخة المعتمدة حاليًا</summary>@include('companies.info',['version'=>'published'])</details>@endif
@else
@include('companies.info',['version'=>'published'])
@endif
@if($company->published)<section class="panel">@include('partials.share-item',['type'=>'company','id'=>$company->id,'shareLabel'=>'شارك الشركة','owner'=>$own])</section>@endif
@if($own && $company->state!=='archived')
<form method="post" action="/companies/{{$company->id}}/decide" data-confirm="إخفاء الشركة وسحب أي طلب قيد المراجعة؟ تقدر تعدّلها وتبعتها للمراجعة تاني.">@csrf
<input type="hidden" name="revision" value="{{$company->revision}}"><button class="plain danger" name="action" value="archive">{{$company->published?'إخفاء الشركة':'سحب الطلب'}}</button></form>
@endif
</div>
@endsection
