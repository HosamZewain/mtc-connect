<div class="wrap stack member-hub">
@if($me->staff())<a class="textlink" href="/admin">{{mtcIcon('shield-check')}} لوحة الإدارة {{mtcIcon('arrow-left')}}</a>@endif
@if($me->super&&str_ends_with($me->email,'@mtc.invalid'))<a class="notice" href="/settings">حدّث إيميل الإدارة وكلمة المرور من الإعدادات</a>@endif
@if($me->whatsapp&&!internationalPhone($me->whatsapp))<p class="notice">رقم WhatsApp محتاج مراجعة. <a href="/profile?tab=basics">راجع الرقم وانشر التحديث</a></p>@endif
@if($me->hidden)<p class="notice">بروفايلك مخفي حاليًا. <a href="/settings">إعدادات الظهور</a></p>@endif
<section class="stack latest-section"><div class="spread"><h2>أحدث الأعضاء</h2><a href="/people">كل الأعضاء</a></div>
<div class="grid three people-grid latest-people">@forelse($people as $person)@include('partials.person')@empty<p>هنا هتلاقي الأعضاء الجدد بعد قبولهم.</p>@endforelse</div></section>
@if($me->state==='active')
<div class="spread"><h2>طلبات التواصل</h2><a href="/connections">كل الطلبات</a></div>
@forelse($requests as $req)<a class="panel spread" href="/connections"><b>{{$senders[$req->sender]??''}} · {{$req->reason}}</b> مراجعة الطلب {{mtcIcon('arrow-left')}}</a>
@empty<p class="muted">مفيش طلبات جديدة.</p>@endforelse
@endif
<div class="spread"><h2>المناسبات الجاية</h2><a href="/events">كل المناسبات</a></div>
<div class="grid {{$events->count()===1?'single-meet':'three'}}">@forelse($events as $event)@include('partials.event')@empty<p>لسه مفيش مناسبات جاية.</p>@endforelse</div>
<div class="spread"><h2>أحدث الفرص</h2><a href="/opportunities">كل الفرص</a></div>
<div class="grid two opp-grid">@forelse($opps as $row)@include('partials.opp')@empty<p>لسه مفيش فرص منشورة.</p>@endforelse</div>
</div>
