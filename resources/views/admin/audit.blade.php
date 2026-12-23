<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">الإجراء</th><th scope="col">المعرّف المرتبط</th><th scope="col">المسؤول</th><th scope="col">التوقيت</th><th scope="col">التفاصيل</th></tr></thead>
<tbody>
@foreach($rows as $entry)
<tr>
<td>{{$entry->action}}</td><td><bdi>{{$entry->subject?:'—'}}</bdi></td><td>{{$entry->actor?'#'.$entry->actor:'النظام'}}</td>
<td>{{startsOn($entry->created_at)}}</td><td>@if($entry->detail)<button type="button" class="soft" data-dialog="audit-{{$entry->id}}">{{mtcIcon("eye")}} عرض</button>
@component('admin.slot',['id'=>'audit-'. $entry->id,'heading'=>'تفاصيل الإجراء'])
<h3>{{$entry->action}}</h3><p class="copy">{{$entry->detail}}</p>
@endcomponent
@else — @endif</td>
</tr>
@endforeach
</tbody></table></div>
