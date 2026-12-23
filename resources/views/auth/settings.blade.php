@extends('layout')
@section('title','إعدادات الحساب')
@push('head')
<link rel="stylesheet" href="/assets/member.css?v=5">
@endpush
@section('content')
@php
    $active = $me->state === 'active';
    $initialOwner = $me->super && str_ends_with($me->email,'@mtc.invalid');
    $canEditEmail = $me->super && $active && !$initialOwner;
    $editing = $errors->any() ? old('action') : null;
@endphp
<div class="stack narrow account-settings">
<h1>إعدادات الحساب</h1>
@if(in_array($me->state,['active','draft','revise']))
<section class="panel stack">
    <div class="spread">
        <h2>البروفايل</h2>
        <a href="/profile" class="btn soft">{{mtcIcon('pencil')}} تعديل البروفايل</a>
    </div>
    @if($active)
    <form method="post" action="/settings" class="stack visibility-form" id="visibility">@csrf
        <h3>الظهور والتواصل</h3>
        <label class="check"><input type="checkbox" name="hidden" id="profile-hidden" @checked($me->hidden)>إخفاء البروفايل من دليل الأعضاء</label>
        <label class="check"><input type="checkbox" name="available" id="profile-available" @checked($me->available)>متاح لاستقبال طلبات تواصل</label>
        <input type="hidden" name="hide_connections" value="0">
        <label class="check"><input type="checkbox" name="hide_connections" value="1" @checked($me->hide_connections)>إخفاء قائمة Connections عن باقي الأعضاء</label>
        <small>لو أخفيتها، اسمك كمان مش هيظهر في قوائم الأعضاء التانيين. جهات اتصالك هتفضل متاحة ليك في صفحة التواصل.</small>
        <p class="small" id="visibility-note" hidden>إخفاء البروفايل بيوقف طلبات التواصل وبيقفل رابط المشاركة العامة.</p>
        <div class="spread"><button>حفظ الخصوصية</button><a class="textlink" href="/people/{{$me->id}}">{{mtcIcon('eye')}} عرض البروفايل</a></div>
    </form>
    @endif
</section>
@if($active)
@include('partials.sharing-settings')
@endif
@endif
<section class="panel credentials">
    <h2>بيانات الدخول</h2>
    @if($initialOwner)
    <details name="credentials" @if($editing==='owner') open @endif>
        <summary class="setting-row"><span>{{mtcIcon('shield-check')}} إعداد حساب المدير</span><span class="edit-label">تعديل</span><span class="close-label">إغلاق</span></summary>
        <form method="post" class="stack">@csrf
            <input type="hidden" name="action" value="owner">
            <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" autocomplete="username" required value="{{old('email',session('activation.email'))}}"></label>
            <label>كلمة المرور الحالية<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>كلمة المرور الجديدة (٦ أحرف على الأقل)<input type="password" name="password" minlength="{{ \App\Models\User::PASSWORD_MIN_LENGTH }}" autocomplete="new-password" required></label>
            <label>تأكيد كلمة المرور<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button>حفظ بيانات الدخول</button>
        </form>
    </details>
    @elseif($canEditEmail)
    <details name="credentials" id="login-email" @if($editing==='login_email') open @endif>
        <summary class="setting-row">
            <span class="line">{{mtcIcon('mail')}}<span>إيميل الدخول<bdi dir="ltr">{{$me->email}}</bdi></span></span>
            <span class="edit-label">تعديل</span><span class="close-label">إغلاق</span>
        </summary>
        <form method="post" action="/settings" class="stack">@csrf
            <input type="hidden" name="action" value="login_email">
            <label>الإيميل الجديد<input name="email" type="email" dir="ltr" maxlength="180" required autocomplete="off" value="{{$editing==='login_email'?old('email'):''}}"></label>
            <label>كلمة المرور الحالية<input name="current_password" type="password" autocomplete="current-password" required></label>
            <p class="small">الإيميل الجديد هتستخدمه للدخول واستعادة كلمة المرور.@if(!$me->p('contact')) وهيظهر لجهات اتصالك بعد القبول لو ما حددتش إيميل تواصل منفصل.@endif</p>
            <button>حفظ إيميل الدخول</button>
        </form>
    </details>
    @else
    <div class="setting-row"><span class="line">{{mtcIcon('mail')}}<span>إيميل الدخول<bdi dir="ltr">{{$me->email}}</bdi></span></span></div>
    @endif
    <details name="credentials" id="login-password" @if($editing==='password') open @endif>
        <summary class="setting-row">
            <span class="line">{{mtcIcon('lock-keyhole')}}<span>كلمة المرور<bdi aria-hidden="true">••••••••</bdi></span></span>
            <span class="edit-label">تعديل</span><span class="close-label">إغلاق</span>
        </summary>
        <form class="stack" method="post" action="/settings">@csrf
            <input type="hidden" name="action" value="password">
            <label>كلمة المرور الحالية<input required name="current_password" type="password" autocomplete="current-password"></label>
            <label>كلمة المرور الجديدة (٦ أحرف على الأقل)<input required minlength="{{ \App\Models\User::PASSWORD_MIN_LENGTH }}" name="password" type="password" autocomplete="new-password"></label>
            <label>تأكيد كلمة المرور<input required name="password_confirmation" type="password" autocomplete="new-password"></label>
            <button>حفظ كلمة المرور</button>
        </form>
    </details>
</section>
@if($active && $blocked->isNotEmpty())
<section class="panel stack"><h2>الأعضاء المحظورين</h2>
    @foreach($blocked as $member)
    <form action="/block/{{$member->id}}" method="post" class="spread">@csrf
        <b>{{$member->name}}</b><button class="soft" name="action" value="unblock">إلغاء الحظر</button>
    </form>
    @endforeach
</section>
@endif
@if(!$me->super)
<details class="panel" @if($editing==='delete') open @endif>
    <summary class="danger">طلب حذف الحساب</summary>
    @if($deletion)<p>حالة طلب الحذف · {{stateLabel($deletion->state)}}</p>
    @else
    <p>طلبك هيتراجع بواسطة الإدارة قبل الحذف. تقدر تخفي بروفايلك من الدليل أثناء الانتظار.</p>
    <form class="stack" method="post">@csrf
        <label class="check"><input type="checkbox" name="confirm" required>عايز أقدم طلب حذف حسابي وبياناتي</label>
        <button class="danger" name="action" value="delete">إرسال الطلب للإدارة</button>
    </form>
    @endif
</details>
@endif
</div>
@endsection
