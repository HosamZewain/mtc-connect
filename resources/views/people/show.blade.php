@extends('people.profile-page')
@section('title',$person->name)
@php
    use App\Support\MemberProfile;
    $publicView = false;
    $displayName = $person->name;
    $coverUrl = $person->p('cover') ? '/files/'.$person->id.'/cover?v='.imageVersion($person->p('cover')) : null;
    $role = $person->p('role');
    $city = $person->p('city');
    $years = $person->p('years');
    $bio = $person->p('bio');
    $time = $person->p('time');
    $joined = $person->joined_at ? memberDate($person->joined_at) : null;
    $joinedDate = $person->joined_at?->toDateString();
    $canRequest=!$me->is($person)&&!$retry&&!$link&&$person->available&&!$me->hidden;
    $missing=$own?MemberProfile::missing($person,$works):[];
    $shared=$me->is($person)?collect():collect(['skill','specialty','field'])
        ->flatMap(fn($key)=>array_intersect($person->p($key,[]),$me->p($key,[])))
        ->map(fn($id)=>$terms->get($id))->filter()->reject(fn($label)=>in_array($label,['Other','Learning'],true))->unique()->take(2);
    $connected = $link?->state==='accepted';
    $publicUrl = $person->shareUrl();
    $badges = $person->badges();
    $groups = $items->groupBy('side');
    $titles = ['skill'=>'المهارات','specialty'=>'التخصصات','field'=>'المجالات','industry'=>'القطاعات'];
    $expertise = collect($titles)
        ->map(fn($title,$key)=>collect($person->p($key,[]))->unique()->map(fn($id)=>$terms->get($id))->filter()->values())
        ->filter(fn($labels)=>$labels->isNotEmpty());
    $audiences = collect($person->p('links',[]))->pluck('access')
        ->when($person->p('cv'),fn($levels)=>$levels->push($person->p('cv_access')))
        ->unique()->filter(fn($level)=>$memberPreview?$level==='members':$me->allowsAudience($person,$level));
    $socials = collect($person->p('links',[]))->filter(fn($social)=>$audiences->containsStrict($social['access']));
    $showCv = $person->p('cv') && $audiences->containsStrict($person->p('cv_access'));
    $hasSidebar=$connected || $expertise->isNotEmpty() || $badges->isNotEmpty() || $time || $showCv;
    $hasMain=$items->isNotEmpty() || $own || $bio || $works->isNotEmpty() || $opportunities->total() || $companies->total() || $attended->isNotEmpty();
@endphp

@section('profile-before')
@if($own) @include('partials.unpublished-profile') @endif
@if($memberPreview)
<div class="notice spread"><span>معاينة لعضو خارج جهات اتصالك. @if($person->hidden)بروفايلك مخفي حاليًا.@endif</span><a href="/people/{{$person->id}}">رجوع لبروفايلي</a></div>
@endif
@endsection

@section('portrait')
@include('partials.avatar')
@if($own)
    <a class="btn soft" href="/profile">{{mtcIcon('pencil')}} تعديل البروفايل</a>
@elseif($memberPreview)
    @if($person->available)<button type="button" disabled title="المعاينة فقط">{{mtcIcon('user-plus')}} طلب تواصل</button>@endif
@elseif($connected)
    <a href="#contact-info" class="btn soft">{{mtcIcon('user-check')}} بيانات التواصل</a>
@elseif($link)
    <a class="btn soft" href="/connections">طلب قيد الانتظار</a>
@elseif($canRequest)
    <a class="btn" data-connect href="#connect">{{mtcIcon('user-plus')}} طلب تواصل</a>
@endif
@endsection

@section('member-status')
@if($own && $person->hidden)<a class="tag gray" href="/settings">{{mtcIcon('lock-keyhole')}} بروفايلك مخفي</a>
@elseif($connected)<span class="tag mint">{{mtcIcon('user-check')}} ضمن جهات اتصالك</span>
@elseif($retry)<span class="tag gray">تقدر تبعت تاني يوم {{MemberProfile::number(startsOn($retry))}}</span>
@elseif(!$link && $person->available)<span class="tag mint"><i></i> متاح للتواصل</span>
@elseif(!$link)<span class="tag gray">طلبات التواصل متوقفة</span>@endif
@endsection

@section('member-tools')
@if($shared->isNotEmpty())<div class="chips common-interests">{{mtcIcon('sparkles')}} بينكم اهتمام مشترك @foreach($shared as $label)<bdi>{{$label}}</bdi>@endforeach</div>@endif
@if($own)
<div class="spread owner-tools"><a class="textlink" href="/people/{{$person->id}}?preview=1">{{mtcIcon('eye')}} شوفه زي الأعضاء</a>
<span title="من زيارات الأعضاء، بدون احتساب زياراتك">مشاهدات البروفايل · <b>{{MemberProfile::number(number_format($person->profile_views))}}</b></span></div>
@endif
@if(!$me->is($person) && !$link && $me->hidden)<a class="small" href="/settings">أظهر بروفايلك من الإعدادات عشان تقدر تبعت طلب تواصل.</a>@endif
@endsection

@section('completion')
@if($missing)
<aside class="highlight stack compact"><h2>بروفايلك ناقصه {{implode(' و',$missing)}}</h2>
<div class="row">@foreach($missing as $tab=>$label)<a class="btn soft" href="/profile?tab={{$tab}}">{{mtcIcon('plus')}} أضف {{$label}}</a>@endforeach</div></aside>
@endif
@endsection

@section('contributions')
@if($works->isNotEmpty() || $own)
<section class="panel stack" id="work"><div class="spread"><h2><span class="section-icon">{{mtcIcon('images')}}</span>نماذج الأعمال</h2>
@if($own)<a href="/profile/work" class="textlink">{{mtcIcon('plus')}} {{$works->isEmpty()?'أضف عمل':'إدارة الأعمال'}}</a>@endif</div>
@if($works->isNotEmpty())
<div class="work-grid">
@foreach($works as $work)
<article>
<a href="{{$work->url ?: '/people/'.$person->id.'/work/'.$work->id.'?v='.imageVersion($work->image)}}" target="_blank" rel="noopener noreferrer nofollow">
<img loading="lazy" alt="{{$work->title}}" src="/people/{{$person->id}}/work/{{$work->id}}?v={{imageVersion($work->image)}}">
<div class="spread"><bdi>{{$work->title}}</bdi> {{mtcIcon('arrow-up-left')}}</div></a>
@if($own)<small>{{audienceName($work->access)}}</small>@endif
</article>
@endforeach
</div>
@endif
</section>
@endif
@include('people.contributions')
@if($attended->isNotEmpty())
<section class="panel stack past-events">
    <h2><span class="section-icon">{{mtcIcon('calendar-check')}}</span>لقاءات المجتمع @if($attended->isNotEmpty())<span class="tag">{{MemberProfile::number($attended->count())}}</span>@endif</h2>
    @foreach($attended as $event)
    <a class="past-event" href="/events/{{$event->id}}">
        @if($event->cover)<img loading="lazy" src="/events/{{$event->id}}/cover?v={{imageVersion($event->cover)}}" alt="">@endif
        <span><strong>{{$event->title}}</strong><small><time datetime="{{substr($event->starts,0,10)}}">{{memberDate($event->starts)}}</time> · {{$event->place}}</small></span>
        {{mtcIcon('arrow-left')}}
    </a>
    @endforeach
</section>
@endif
@endsection

@section('contact-info')
@if($connected)
<section class="panel stack" id="contact-info">
    <div class="spread"><h2><span class="section-icon">{{mtcIcon('messages-square')}}</span>بيانات التواصل</h2><a href="/connections">إدارة الاتصال</a></div>
    <div class="member-columns">
        @if($phone=internationalPhone($person->whatsapp))
        <a class="resource" href="https://wa.me/{{ltrim($phone,'+')}}" rel="noopener" target="_blank">{{mtcIcon('phone')}}<span>WhatsApp<bdi dir="ltr">{{$phone}}</bdi></span></a>
        @else<p>رقم WhatsApp محتاج مراجعة. استخدم الإيميل للتواصل حاليًا.</p>@endif
        <a class="resource" href="mailto:{{$person->p('contact')?:$person->email}}">{{mtcIcon('mail')}}<span>الإيميل<bdi dir="ltr">{{$person->p('contact')?:$person->email}}</bdi></span></a>
    </div>
</section>
@endif
@endsection

@section('cv')
@if($showCv)
<section class="panel stack">
    <h2><span class="section-icon">{{mtcIcon('files')}}</span>السيرة الذاتية</h2>
    <div class="spread"><a class="btn soft" href="/files/{{$person->id}}/cv?v={{imageVersion($person->p('cv'))}}"  target="_blank" rel="noopener">{{mtcIcon('files')}} عرض الـCV</a>
        @if($own)<small class="muted">{{audienceName($person->p('cv_access'))}}</small>@endif
        <a class="textlink" href="/files/{{$person->id}}/cv?download=1&amp;v={{imageVersion($person->p('cv'))}}" >{{mtcIcon('download')}} تحميل</a>
    </div>
</section>
@endif
@endsection

@section('network')
@if($network && $network->total())
<section class="panel stack" id="connections">
<div class="spread"><h2><span class="section-icon">{{mtcIcon('users')}}</span> Connections <span class="tag">{{MemberProfile::number($network->total())}}</span></h2>
@if($own)<a href="/settings#visibility">خصوصية القائمة</a>@endif</div>
<div class="network-grid">
@foreach($network as $contact)
<a class="line" href="/people/{{$contact->id}}">@include('partials.avatar',['person'=>$contact])
<span><bdi>{{$contact->name}}</bdi>@if($contact->p('role'))<small><bdi>{{$contact->p('role')}}</bdi></small>@endif</span></a>
@endforeach
</div>
@if($network->hasPages())
<nav class="row" aria-label="تصفح جهات الاتصال">
@if($network->previousPageUrl())<a class="btn soft" href="{{$network->previousPageUrl()}}">السابق</a>@endif
@if($network->nextPageUrl())<a class="btn soft" href="{{$network->nextPageUrl()}}">التالي</a>@endif
</nav>
@endif
</section>
@elseif($own && $person->hide_connections)
<a href="/settings#visibility" class="textlink">{{mtcIcon('lock-keyhole')}} قائمة Connections مخفية · تعديل الخصوصية</a>
@endif
@endsection

@section('profile-after')
@if(!$me->is($person))
@if($canRequest)@include('people.connect')@endif
<div class="spread">@include('partials.report',['kind'=>'profile','target'=>$person->id])<form action="/block/{{$person->id}}" method="post" data-confirm="هيتوقف التواصل وتتقفل أي علاقة قائمة بينكم. استمرار؟">@csrf<button class="plain danger">حظر العضو</button></form></div>
@endif
@endsection
