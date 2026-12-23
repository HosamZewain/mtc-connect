@push("actions")
<button type="button" class="" data-dialog="daily-limit">{{mtcIcon("settings")}} الحد اليومي</button>
@endpush
@component('admin.slot',['id'=>'daily-limit','heading'=>'حد طلبات التواصل'])
<form class="panel stack" action="/admin/access" method="post">@csrf<label>عدد طلبات التواصل الصادرة لكل عضو يوميًا<input name="limit" type="number" min="1" max="500" required value="{{setting('limit',10)}}"></label><button>تحديث الحد</button></form>

@endcomponent
<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">العضو</th><th scope="col">الدور</th><th scope="col">عدد الصلاحيات</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $person)
<tr>
<td><bdi>{{$person->name}}</bdi> <small>#{{$person->id}}</small></td>
<td>{{$person->permissions?'مشرف':'عضو'}}</td><td>{{count($person->permissions??[])}}</td><td><button type="button" class="soft" data-dialog="access-{{$person->id}}">{{mtcIcon("shield-check")}} الصلاحيات</button>
@component('admin.slot',['id'=>'access-'. $person->id,'heading'=>'تحديد الصلاحيات'])
<h3>{{$person->name}}</h3><p>إلغاء كل الاختيارات بيرجّعه عضو عادي.</p><form method="post" class="stack" action="/admin/access" data-confirm="تحديث صلاحيات العضو؟">@csrf<input type="hidden" name="user_id" value="{{$person->id}}">
<div class="checklist">@foreach(config('mtc.roles') as $key=>$label)<label><input type="checkbox" name="permissions[]" value="{{$key}}" @checked($person->allowed($key))>{{$label}}</label>@endforeach</div><button>حفظ الصلاحيات</button></form>
@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
