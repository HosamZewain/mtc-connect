<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">الفرصة</th><th scope="col">صاحب الفرصة</th><th scope="col">الحالة</th><th scope="col">آخر تحديث</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $row)
<tr>
@php
$review=$u->allowed('opps')||$u->allowed('publishOpp');
$info=json_decode(($review?$row->pending:null)??$row->published??'{}',true);
$waiting=$review && $row->pending && !$row->note && $row->state!=='closed';
@endphp
<td><bdi>{{$info['title']??'—'}}</bdi></td>
<td><bdi>{{$row->owner_name}}</bdi></td>
<td><span class="tag state-{{$waiting?'pending':$row->state}}">{{$waiting?'قيد المراجعة':stateLabel($row->state)}}</span></td>
<td>{{startsOn($row->updated_at)}}</td><td><button type="button" class="soft" data-dialog="opp-{{$row->id}}">{{mtcIcon("eye")}} عرض</button>
@component('admin.slot',['id'=>'opp-'. $row->id,'heading'=>'تفاصيل الفرصة'])
<div class="panel stack">
<div class="spread"><b>{{$row->owner_name}}</b><span class="tag">{{stateLabel($row->state)}}</span></div>
@if($row->published)<div class="box stack compact"><b>النسخة المعتمدة</b>@include('partials.oppinfo',['data'=>json_decode($row->published,true)])</div>@endif
@if($row->pending&&($u->allowed('opps')||$u->allowed('publishOpp')))
<div class="highlight stack compact"><b>النسخة المقدمة</b>@include('partials.oppinfo',['data'=>json_decode($row->pending,true)])</div>
@if($row->note)<p>قرار المراجعة · {{$row->note}}</p>@endif
@if($u->allowed('publishOpp')&&$row->state!=='closed'&&!$row->note)
<form class="stack" action="/opportunities/{{$row->id}}/decide" method="post">@csrf<input type="hidden" name="version" value="{{hash('sha256',$row->pending)}}"><label>سبب الرفض أو طلب التعديل<input name="note" maxlength="400"></label>
<div class="row"><button name="action" value="publish">اعتماد ونشر</button><button class="soft" name="action" value="revise">طلب تعديل</button><button name="action" value="rejected" class="plain danger">رفض</button></div></form>
@endif @endif
@if($u->allowed('closeOpp')&&$row->state!=='closed')@include('partials.closeopp')@endif</div>

@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
