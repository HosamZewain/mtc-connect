@if($u->allowed('editEvent')) @push('actions')<a class="btn" href="/admin/events/edit">{{mtcIcon('plus')}} إنشاء مناسبة</a>@endpush @endif
<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">المناسبة</th><th scope="col">البداية</th><th scope="col">الحضور</th><th scope="col">الحالة</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $event)
<tr>
<td><div class="line">@if($event->cover)<img width="48" height="42" loading="lazy" class="admin-cover" alt="" src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}">@endif
<div><a href="/events/{{$event->id}}"><bdi>{{$event->title}}</bdi></a><small>{{$event->place}}</small></div></div></td>
<td>{{startsOn($event->starts)}}</td><td>
@if(now()->gte($event->ends))
<span class="tag mint">{{isset($event->actual_attendance) ? 'فعلي · '.number_format($event->actual_attendance) : 'لقاء سابق'}}</span>
@elseif($u->super && $event->state==='published')
<a href="/admin/events/{{$event->id}}/attendance" class="line">{{mtcIcon('users')}} قائمة الحضور <span class="tag mint">{{$event->confirmed_count}}</span></a>
@else<span class="tag mint">{{$event->confirmed_count}}</span>@endif
</td>
<td><span class="tag state-{{$event->state}}">{{stateLabel($event->state)}}</span></td><td><button type="button" class="soft" data-dialog="event-{{$event->id}}">{{mtcIcon("settings")}} إدارة</button>
@component('admin.slot',['id'=>'event-'. $event->id,'heading'=>'إدارة المناسبة'])
<h3>{{$event->title}}</h3><p>{{startsOn($event->starts)}} · {{$event->place}}</p>
<a href="/events/{{$event->id}}">فتح المناسبة</a>
@if($u->super && $event->state==='published')
<a class="btn soft" href="/admin/events/{{$event->id}}/attendance">{{mtcIcon('users')}} عرض قائمة الحضور وتنزيلها</a>
@endif
@if($event->state!=='cancelled')
@if($me->allowed('editEvent')&&($event->state==='draft'||$me->allowed('publishEvent')))<a href="/admin/events/edit/{{$event->id}}">تعديل</a>@endif
@if($me->allowed('publishEvent')&&$event->state==='draft')<form action="/admin/events/{{$event->id}}/decide" method="post">@csrf<button name="action" value="publish">{{now()->gte($event->ends) ? 'نشر كلقاء سابق' : 'نشر للجميع'}}</button></form>@endif
@if($me->allowed('cancelEvent'))<form method="post" action="/admin/events/{{$event->id}}/decide" data-confirm="إلغاء المناسبة وإبلاغ المسجلين؟">@csrf<button class="plain danger" name="action" value="cancel">إلغاء المناسبة</button></form>@endif
@endif
@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
