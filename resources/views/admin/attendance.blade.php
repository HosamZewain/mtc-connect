@extends('admin.shell')
@section('title','قائمة الحضور')
@section('content')
<div class="spread">
    <a href="/admin/events">{{mtcIcon('arrow-right')}} كل المناسبات</a>
    <a href="/events/{{$event->id}}">فتح المناسبة {{mtcIcon('arrow-up-left')}}</a>
</div>
<div class="spread page-heading">
    <div>
        <h1>قائمة الحضور <span class="tag mint">{{$total}} مؤكّد</span></h1>
        <h3><bdi>{{$event->title}}</bdi></h3>
        <small>{{startsOn($event->starts)}} · {{$event->place}}</small>
    </div>
    @if($total)
    <form action="/admin/events/{{$event->id}}/attendance/download" method="post">
        @csrf
        <button type="submit">{{mtcIcon('download')}} تنزيل الكل Excel ({{$total}})</button>
    </form>
    @endif
</div>
<div class="line"><span class="tag">{{mtcIcon('lock-keyhole')}} للمدير فقط</span>
<small class="muted">التنزيل يشمل كل اللي أكّدوا الحضور حتى لو استخدمت الفلاتر. البيانات دي لتنظيم اللقاء فقط.</small></div>
<form class="panel admin-filters" method="get" action="/admin/events/{{$event->id}}/attendance">
    <label>بحث في الحضور<input type="search" name="q" value="{{request('q')}}" maxlength="90" placeholder="الاسم أو المسمى الوظيفي"></label>
    <label>رقم التليفون<select name="phone">
        <option value="">الكل</option>
        <option value="yes" @selected(request('phone')==='yes')>برقم تليفون</option>
        <option value="no" @selected(request('phone')==='no')>بدون رقم تليفون</option>
    </select></label>
    <button>{{mtcIcon('search')}} بحث</button>
    @if(request()->filled('q') || request()->filled('phone'))
        <a href="/admin/events/{{$event->id}}/attendance">مسح الفلاتر</a>
        <small>{{$rows->total()}} نتيجة</small>
    @endif
</form>
@if($rows->count())
<div class="data-frame">
    <table class="data-grid" aria-label="قائمة الحضور المؤكد">
        <thead><tr>@foreach(\App\Support\AttendanceWorkbook::HEADERS as $label)<th scope="col">{{$label}}</th>@endforeach</tr></thead>
        <tbody>
        @foreach($rows as [$name,$email,$role,$phone])
            <tr>
                <td><bdi>{{$name}}</bdi></td>
                <td><bdi dir="ltr">{{$email}}</bdi></td>
                <td><bdi>{{$role?:'—'}}</bdi></td>
                <td>@if($phone)<a href="tel:{{$phone}}"><bdi dir="ltr">{{$phone}}</bdi></a>@else<span class="muted">غير مسجّل</span>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<small class="muted">الإيميل هو إيميل التواصل لو العضو حدّده، وإلا بنعرض إيميل الحساب. رقم التليفون هو رقم WhatsApp المسجّل في البروفايل.</small>
@else
<div class="empty">{{$total?'مفيش نتائج مطابقة.':'لسه محدش أكّد حضوره.'}}</div>
@endif
@include('admin.pages')
@endsection
