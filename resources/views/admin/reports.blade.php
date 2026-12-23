<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">نوع البلاغ</th><th scope="col">رقم العنصر</th><th scope="col">تاريخ البلاغ</th><th scope="col">الحالة</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $row)
<tr>
<td>{{$table['kinds'][$row->kind]??'بلاغ'}}</td><td><bdi>#{{$row->target}}</bdi></td>
<td>{{startsOn($row->created_at)}}</td><td><span class="tag state-{{$row->state}}">{{stateLabel($row->state)}}</span></td>
<td><button type="button" class="soft" data-dialog="report-{{$row->id}}">{{mtcIcon("eye")}} عرض</button>
@component('admin.slot',['id'=>'report-'. $row->id,'heading'=>'تفاصيل البلاغ'])
<div class="panel stack"><div class="spread"><b>{{['profile'=>'بروفايل','opportunity'=>'فرصة','interest'=>'رسالة اهتمام','connection'=>'طلب تواصل'][$row->kind]??''}} · #{{$row->target}}</b><span class="tag">{{stateLabel($row->state)}}</span></div>
@if($row->state==='closed')<p>{{$row->decision}}</p>
@else<form class="stack" action="/admin/reports/{{$row->id}}" method="post">@csrf
@if($row->assigned)
<p class="copy">{{$row->message}}</p><a href="/admin/members/{{$row->subject}}">مراجعة العضو المعني</a>
@if($row->kind==='opportunity')<a href="/opportunities/{{$row->target}}">فتح الفرصة</a>@endif
@if(in_array($row->kind,['connection','interest']))<div class="box">{{DB::table($row->kind==='interest'?'interests':'connections')->where('id',$row->target)->value('message')}}</div>@endif
<label>القرار الداخلي<textarea name="decision" maxlength="500"></textarea></label>
<div class="row"><button name="action" value="close">حفظ القرار وإغلاق البلاغ</button><button class="outline" name="action" value="release">ترك البلاغ لمشرف آخر</button></div>
@else<button name="action" value="assign">استلام البلاغ للمراجعة</button>@endif
</form>@endif</div>
@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
