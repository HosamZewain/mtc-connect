@php
    $hasPendingRequests = $active && (isset($requests) ? $requests->isNotEmpty() :
        DB::table('connections')->where(['recipient'=>$me->id,'state'=>'pending'])
            ->whereIn('sender', \App\Models\User::visible($me)->select('id'))->exists());
    $accountPath = $currentSection === 'profile' && !request()->is('profile/work*') && $active ? '/people/'.$me->id : '/'.request()->path();
    $accountLinks = $active
        ? [['/people/'.$me->id,'بروفايلي','circle-user-round'],['/profile/work','نماذج أعمالي','images']]
        : [['/status','حالة العضوية','clock-3']];
    if (in_array($me->state,['draft','revise'])) $accountLinks[]=['/profile','كمّل بروفايلك','pencil'];
    $accountLinks[]=['/settings','إعدادات الحساب','settings'];
    if ($me->staff()) $accountLinks[]=['/admin','لوحة الإدارة','shield-check'];
@endphp
<div class="hub-shade" hidden></div>
<aside id="hub-rail" aria-label="قائمة المجتمع">
    <div class="hub-brand">
        <a href="/" dir="ltr"><img src="/assets/mark.svg?v=dtc1" alt="DTC" width="61" height="40"><b>Connect</b></a>
        <button type="button" class="hub-close" aria-label="إغلاق القائمة">{{mtcIcon('x')}}</button>
    </div>
    <div class="hub-sections">
        <h3>المجتمع</h3>
        <nav aria-label="التنقل الرئيسي">
            @foreach(['home','people','companies','events','opportunities','connections'] as $key)
                @isset($links[$key])
                    @php([$label,$icon]=$links[$key])
                    <a href="{{$key==='home'?'/':'/'.$key}}" title="{{$label}}" aria-label="{{$label}}" @if($key===$currentSection) aria-current="page" @endif>
                        {{mtcIcon($icon)}}<span>{{$label}}</span>
                        @if($key==='connections' && $hasPendingRequests)<i class="hub-dot" title="طلبات تواصل جديدة"></i>@endif
                    </a>
                @endisset
            @endforeach
        </nav>
        <h3>حسابي</h3>
        <nav aria-label="روابط حسابي">
            @foreach($accountLinks as [$href,$label,$icon])
                <a href="{{$href}}" title="{{$label}}" aria-label="{{$label}}" @if($href===$accountPath) aria-current="page" @endif>{{mtcIcon($icon)}}<span>{{$label}}</span></a>
            @endforeach
        </nav>
    </div>
    <button type="button" class="hub-fold" aria-controls="hub-rail" aria-expanded="true" aria-label="طي القائمة" title="طي القائمة">{{mtcIcon('panels-top-left')}}<span>طي القائمة</span></button>
    <details class="hub-account">
        <summary aria-label="حسابي" title="حسابي">
            @include('partials.avatar',['person'=>$me])
            <span><bdi>{{$me->name}}</bdi><small>إدارة الحساب</small></span>{{mtcIcon('chevron-down')}}
        </summary>
        <div>
            @if($active)
                <a href="/profile">{{mtcIcon('pencil')}} تعديل البروفايل</a>
                <a href="/companies?mine=1">{{mtcIcon('building-2')}} شركات أضفتها</a>
                <a href="/opportunities?mine=1">{{mtcIcon('briefcase-business')}} فرص أضفتها</a>
                <a href="/opportunities?interested=1">{{mtcIcon('heart')}} اهتماماتي</a>
            @endif
            <a href="/alerts#install-panel">{{mtcIcon('smartphone')}} تثبيت التطبيق والإشعارات</a>
            <form method="post" action="/logout">@csrf<button type="submit">{{mtcIcon('log-out')}} تسجيل خروج</button></form>
        </div>
    </details>
</aside>
<nav class="hub-mobile" aria-label="القائمة السريعة">
    @foreach(['home','people','events','opportunities'] as $key)
        @php([$label,$icon]=$links[$key])
        <a href="{{$key==='home'?'/':'/'.$key}}" @if($key===$currentSection) aria-current="page" @endif>{{mtcIcon($icon)}}{{$label}}</a>
    @endforeach
    <button type="button" aria-controls="hub-rail" aria-expanded="false">{{mtcIcon('menu')}}المزيد</button>
</nav>
