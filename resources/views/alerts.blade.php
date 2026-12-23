@extends('layout')
@section('title','الإشعارات')
@section('content')
<div class="stack narrow"><div class="spread"><h1>الإشعارات</h1><form method="post" action="/alerts/read">@csrf<button class="soft">تحديد الكل كمقروء</button></form></div>
@include('partials.install')
<section class="highlight stack" id="device-notifications">
<h2>إشعارات على الجهاز ده</h2>
<p>إعلانات المجتمع ممكن تظهر بعنوانها ومختصرها على شاشة القفل. التنبيهات الشخصية هتظهر من غير تفاصيل.</p>
<div class="row"><button type="button" id="push" data-key="{{config('mtc.vapid.publicKey')}}" disabled>تفعيل الإشعارات</button>
<button type="button" class="outline" id="push-test" hidden>إرسال إشعار تجريبي لجهازي</button></div>
<small id="push-status" role="status">بنتحقق من دعم الجهاز للإشعارات…</small>
</section>
@forelse($alerts as $a)<form action="/alerts/{{$a->id}}/open" method="post">@csrf<button class="panel stack compact cardlink alert-card"><span class="spread"><b>{{$a->title}}</b>@unless($a->seen)<span class="tag mint">جديد</span>@endunless</span>@if($a->body)<span class="copy">{{$a->body}}</span>@endif<small class="muted">{{startsOn($a->created_at)}}</small></button></form>@empty<p class="empty">لسه مفيش إشعارات.</p>@endforelse
{{$alerts->links()}}</div>
@endsection
