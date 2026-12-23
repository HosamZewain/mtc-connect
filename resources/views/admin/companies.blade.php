<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">الشركة</th><th scope="col">أضافها</th><th scope="col">الحالة</th><th scope="col">آخر تحديث</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $company)
<tr>
@php($info=$company->pending??$company->published)
<td><bdi>{{$info['name']??'—'}}</bdi><small>{{$info['city']??''}}</small></td>
<td><bdi>{{$company->submitter->name}}</bdi></td>
<td><span class="tag state-{{$company->state}}">{{$company->statusLabel()}}</span></td>
<td>{{startsOn($company->updated_at)}}</td>
<td><button type="button" class="soft" data-dialog="company-{{$company->id}}">{{mtcIcon("eye")}} مراجعة</button>
@component('admin.slot',['id'=>'company-'. $company->id,'heading'=>'مراجعة الشركة'])
<section class="panel stack co-review">
<div class="spread"><b>أضافها <bdi>{{$company->submitter->name}}</bdi></b><span class="tag">{{$company->statusLabel()}}</span></div>
@if($company->pending)
@include('companies.info',['version'=>'pending'])
@if($company->published)<details><summary>قارن بالنسخة المعتمدة</summary>@include('companies.info',['version'=>'published'])</details>@endif
@else
@include('companies.info',['version'=>'published'])
@endif
@if($company->note)<p>قرار المراجعة · {{$company->note}}</p>@endif
@if($company->state==='pending')
@if($company->user_id===$u->id && !$u->super)<p>مطلوب مشرف تاني يراجع طلبك.</p>
@else
<form class="stack compact" action="/companies/{{$company->id}}/decide" method="post">@csrf
<input type="hidden" name="revision" value="{{$company->revision}}">
<label>سبب الرفض أو التعديل المطلوب<input name="note" maxlength="400"></label>
<div class="row"><button name="action" value="publish">اعتماد ونشر</button><button name="action" value="revise" class="soft">طلب تعديل</button><button name="action" value="rejected" class="plain danger">رفض</button></div>
</form>
@endif
@endif
@if($company->published)
<form action="/companies/{{$company->id}}/decide" method="post" data-confirm="إخفاء الشركة من دليل الأعضاء؟">@csrf<input type="hidden" name="revision" value="{{$company->revision}}"><button class="plain danger" name="action" value="archive">إخفاء من الدليل</button></form>
@endif
</section>
@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
