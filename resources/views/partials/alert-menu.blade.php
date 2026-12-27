@php($unread=DB::table('alerts')->where('user_id',$me->id)->whereNull('seen')->count())
<details class="alert-menu">
<summary class="bell" aria-label="الإشعارات{{$unread?'، غير مقروءة: '.$unread:''}}">{{mtcIcon('bell')}}<sup @if(!$unread) hidden @endif>{{$unread}}</sup></summary>
<section class="alert-popover" aria-labelledby="alert-menu-title">
<div class="alert-menu-head"><h2 id="alert-menu-title">الإشعارات</h2><span @if(!$unread) hidden @endif>غير مقروءة · <b>{{$unread}}</b></span></div>
<div class="alert-menu-list" aria-live="polite"><noscript>افتح صفحة الإشعارات لعرض آخر التحديثات.</noscript></div>
<a class="alert-menu-all" href="/alerts">عرض كل الإشعارات {{mtcIcon('arrow-left')}}</a>
</section>
</details>
