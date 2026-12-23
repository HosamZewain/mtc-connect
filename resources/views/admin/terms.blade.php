@if($u->allowed('terms'))
@push("actions")
<button type="button" class="" data-dialog="new-term">{{mtcIcon("plus")}} إضافة اختيار</button>
@endpush
@component('admin.slot',['id'=>'new-term','heading'=>'إضافة اختيار جديد'])
<form class="panel stack" method="post" action="/admin/term">@csrf
<select name="kind">@foreach(config('mtc.categories') as $key=>$label)<option value="{{$key}}">{{$label}}</option>@endforeach</select><div class="grid two"><input required placeholder="الاسم" name="label"><input placeholder="كلمة بحث بديلة" name="alias"></div><button name="state" value="active">إضافة</button></form>
@endcomponent
@endif
<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">الاسم</th><th scope="col">النوع</th><th scope="col">كلمة بديلة</th><th scope="col">الحالة</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $term)
<tr>
<td><bdi>{{$term->label}}</bdi></td><td>{{config('mtc.categories.'.$term->kind)}}</td><td><bdi>{{$term->alias?:'—'}}</bdi></td>
<td><span class="tag state-{{$term->state}}">{{stateLabel($term->state)}}</span></td><td><button type="button" class="soft" data-dialog="term-{{$term->id}}">{{mtcIcon("pencil")}} تحرير</button>
@component('admin.slot',['id'=>'term-'. $term->id,'heading'=>'تحرير الاختيار'])
<form class="stack" method="post" action="/admin/term">@csrf<input type="hidden" name="id" value="{{$term->id}}"><input type="hidden" name="kind" value="{{$term->kind}}">
<div class="grid two"><label>الاسم<input required name="label" value="{{$term->label}}"></label><label>كلمة بحث بديلة<input name="alias" value="{{$term->alias}}"></label></div>
<div class="row"><button name="state" value="active">حفظ واعتماد</button>@if($term->state==='pending')<button name="state" value="rejected" class="danger">رفض</button>@else<button name="state" value="archived" class="outline">أرشفة</button>@endif</div></form>
@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
