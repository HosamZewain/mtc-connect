<header class="hub-head hub-toolbar">
    <nav aria-label="مسار الصفحة">
        @if(request()->routeIs('shared.profile'))
            <a href="/people">دليل الأعضاء</a>{{mtcIcon('chevron-down')}}<bdi>البروفايل العام</bdi>
        @elseif(request()->is('people/*') && isset($person))
            <a href="/people">دليل الأعضاء</a>{{mtcIcon('chevron-down')}}<bdi>{{$person->name}}</bdi>
        @else
            <a href="/">الرئيسية</a>{{mtcIcon('chevron-down')}}
            <bdi>{{(['profile'=>'بروفايلي','settings'=>'إعدادات الحساب','alerts'=>'الإشعارات','status'=>'حالة العضوية'][$currentSection] ?? $links[$currentSection][0] ?? 'المجتمع')}}</bdi>
        @endif
    </nav>
    @include('partials.alert-menu')
</header>
