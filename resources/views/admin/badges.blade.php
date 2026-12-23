@if($u->allowed('badges'))
@push("actions")
<button type="button" class="" data-dialog="new-badge">{{mtcIcon("plus")}} شارة جديدة</button>
@endpush
@component('admin.slot',['id'=>'new-badge','heading'=>'شارة جديدة'])
@php($badge=null)
<form class="stack" action="/admin/badge" method="post">@csrf<input name="id" type="hidden" value="{{$badge?->id}}">
<div class="grid three"><label>اسم الشارة<input required name="name" value="{{$badge?->name}}"></label><label>اللون<input type="color" name="color" value="{{$badge?->color??'#214bdb'}}"></label><label>الأيقونة<select name="icon">@foreach(['star'=>'نجمة','award'=>'وسام','badge-check'=>'موثّق','heart'=>'قلب','users'=>'مجموعة','calendar-check'=>'حضور','megaphone'=>'إعلان','shield'=>'درع','handshake'=>'تعاون','sparkles'=>'تميّز'] as $icon=>$name)<option value="{{$icon}}" @selected($badge?->icon===$icon)>{{$name}}</option>@endforeach</select></label></div>
<button class="{{$badge?'soft':''}}">{{$badge?'حفظ التعديلات':'إنشاء شارة'}}</button></form>
@endcomponent
@endif
@if($u->allowed('award'))<p>لمنح شارة أو سحبها، افتح صفحة العضو من <a href="/admin/members">العضويات</a>.</p>@endif
<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">الشارة</th><th scope="col">عدد الحاصلين عليها</th><th scope="col">تاريخ الإنشاء</th><th scope="col">الإجراءات</th></tr></thead>
<tbody>
@foreach($rows as $badge)
<tr>
<td>@include('partials.badge')</td><td>{{$badge->awarded}}</td><td>{{$badge->created_at?startsOn($badge->created_at):'—'}}</td>
<td>@if($u->allowed('badges'))<button type="button" class="soft" data-dialog="badge-{{$badge->id}}">{{mtcIcon("pencil")}} تعديل</button>
@component('admin.slot',['id'=>'badge-'. $badge->id,'heading'=>'تعديل الشارة'])
<form class="stack" action="/admin/badge" method="post">@csrf<input name="id" type="hidden" value="{{$badge?->id}}">
<div class="grid three"><label>اسم الشارة<input required name="name" value="{{$badge?->name}}"></label><label>اللون<input type="color" name="color" value="{{$badge?->color??'#214bdb'}}"></label><label>الأيقونة<select name="icon">@foreach(['star'=>'نجمة','award'=>'وسام','badge-check'=>'موثّق','heart'=>'قلب','users'=>'مجموعة','calendar-check'=>'حضور','megaphone'=>'إعلان','shield'=>'درع','handshake'=>'تعاون','sparkles'=>'تميّز'] as $icon=>$name)<option value="{{$icon}}" @selected($badge?->icon===$icon)>{{$name}}</option>@endforeach</select></label></div>
<button class="{{$badge?'soft':''}}">{{$badge?'حفظ التعديلات':'إنشاء شارة'}}</button></form>
@endcomponent
@else<a href="/admin/members">العضويات</a>@endif</td>
</tr>
@endforeach
</tbody></table></div>
