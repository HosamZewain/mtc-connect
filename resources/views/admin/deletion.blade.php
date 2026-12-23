<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">العضو</th><th scope="col">حالة العضوية</th><th scope="col">تاريخ الطلب</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $row)
<tr>
<td><bdi>{{$row->member_name}}</bdi> <small>#{{$row->user_id}}</small></td>
<td><span class="tag state-{{$row->member_state}}">{{stateLabel($row->member_state)}}</span></td>
<td>{{startsOn($row->created_at)}}</td>
<td>@if($row->super||$u->id===$row->user_id||(!$u->super&&json_decode($row->permissions??'[]',true)))غير متاح
@else
<button type="button" class="soft" data-dialog="delete-{{$row->id}}">{{mtcIcon("eye")}} مراجعة</button>
@component('admin.slot',['id'=>'delete-'. $row->id,'heading'=>'مراجعة طلب الحذف'])
<form class="panel stack" action="/admin/reports/{{$row->id}}" method="post" data-confirm="تأكيد نهائي لحذف الحساب وملفاته؟">@csrf<h3>{{$row->member_name}} · #{{$row->user_id}}</h3><small>تاريخ الطلب · {{startsOn($row->created_at)}}</small>
@if($row->member_state==='suspended')<div class="notice error">الحساب موقوف. راجع سبب الإيقاف قبل حذف البيانات والملفات نهائيًا.</div>@endif
<label class="check"><input name="confirm" required type="checkbox">راجعت الطلب وعايز أحذف الحساب وملفاته نهائيًا.</label><button name="action" value="delete" class="danger">تنفيذ طلب الحذف</button></form>

@endcomponent
@endif</td>
</tr>
@endforeach
</tbody></table></div>
