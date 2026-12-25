@php
$landing=request()->is('/');
$registration=request()->is('register') && config('mtc.registration');
$isShared=request()->routeIs('shared.profile');
$eventDetail=request()->routeIs('events.show') && ($event->state??null)==='published';
$eventListing=request()->routeIs('events.index');
$discovery=$landing||$registration||($isShared && $indexed)||(($eventDetail||$eventListing) && !request()->hasAny(['attendee','attending','queue','reply']));
@endphp
@if($landing || $registration || $isShared || $eventDetail || $eventListing)
@php
$headline=$isShared?$title:($registration?'انضم لمجتمع الدلتا للتكنولوجيا':'مجتمع الدلتا للتكنولوجيا والأعمال');
if($eventDetail || $eventListing) $headline=$eventDetail?$event->title:'مناسبات المجتمع';
$pageTitle=$headline.' · DTC Connect';
$description=$isShared?$summary:($registration?'سجّل في DTC Connect وعرّف المجتمع بخبرتك والخدمات وفرص التعاون اللي بتدور عليها. العضوية من سن ١٨ سنة.':Str::limit(Str::squish(($site['intro']['visible']??false)?$site['intro']['body']:siteDefaults()['intro']['body']),170));
$canonical=$isShared?$shareUrl:url($registration?'/register':'/');
$ogImage=$isShared?$image:url('/assets/share-community.jpg?v=dtc1');
if($eventDetail || $eventListing){
    $canonical=$eventDetail?url('/events/'.$event->id):($events->currentPage()===1?url('/events'):$events->url($events->currentPage()));
    $description=$eventDetail?Str::limit(Str::squish(startsOn($event->starts).' · '.$event->place.' · '.$event->description),170):'اكتشف مواعيد وأماكن لقاءات مجتمع الدلتا للتكنولوجيا، وسجّل دخولك لتأكيد حضورك.';
    if($eventDetail && $event->cover) $ogImage=url('/events/'.$event->id.'/cover').'?v='.substr(hash('sha256',$event->cover),0,16);
}
$alt=$isShared && isset($profile['picture'])?'صورة '.($profile['name']??'عضو المجتمع').' على DTC Connect':'DTC Connect · مجتمع الدلتا للتكنولوجيا والأعمال';
if($eventDetail && $event->cover) $alt='غلاف '.$event->title;
$org=['@type'=>'Organization','@id'=>url('/').'#community','name'=>'Delta Tech Community','alternateName'=>'مجتمع الدلتا للتكنولوجيا','url'=>url('/'),'logo'=>url('/assets/icon-512.png?v=dtc1')];
$structured=$landing?['@context'=>'https://schema.org','@graph'=>[$org,['@type'=>'WebSite','name'=>'DTC Connect','url'=>url('/'),'publisher'=>['@id'=>$org['@id']],'inLanguage'=>'ar-EG']]]:null;
if($isShared && $indexed && isset($profile['name'])){
 $structured=['@context'=>'https://schema.org','@type'=>'ProfilePage','url'=>$canonical,'mainEntity'=>array_filter(['@type'=>'Person','name'=>$profile['name'],'jobTitle'=>$profile['role']??null,'image'=>$profile['picture']??null,'description'=>$profile['bio']??null])];
}
@endphp
<title>{{$pageTitle}}</title>
<link rel="canonical" href="{{$canonical}}">
<meta name="description" content="{{$description}}">
<meta property="og:type" content="{{$isShared?'profile':'website'}}">
<meta property="og:locale" content="ar_EG">
<meta property="og:site_name" content="DTC Connect">
<meta property="og:title" content="{{$pageTitle}}">
<meta property="og:url" content="{{$canonical}}">
<meta property="og:description" content="{{$description}}">
<meta property="og:image" content="{{$ogImage}}">
<meta property="og:image:type" content="image/jpeg">
@unless($eventDetail && $event->cover)
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
@endunless
<meta property="og:image:alt" content="{{$alt}}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{$pageTitle}}">
<meta name="twitter:description" content="{{$description}}">
<meta name="twitter:image" content="{{$ogImage}}">
<meta name="twitter:image:alt" content="{{$alt}}">
@if($structured)
<script type="application/ld+json">{!! json_encode($structured,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_UNESCAPED_SLASHES|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endif
@else
<title>@yield('title','مجتمع الدلتا للتكنولوجيا') · DTC Connect</title>
@endif
<meta name="robots" content="{{$discovery?'index, follow, max-image-preview:large':'noindex, nofollow'}}">
