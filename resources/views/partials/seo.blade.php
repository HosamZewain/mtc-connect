@php
$landing=request()->is('/');
$registration=request()->is('register') && config('mtc.registration');
$isProfile=request()->routeIs('shared.profile');
$isShared=$isProfile || request()->routeIs('shared.item');
$discovery=$landing||$registration||($isShared && $indexed);
@endphp
@if($landing || $registration || $isShared)
@php
$headline=$isShared?$title:($registration?'انضم لمجتمع المنصورة للتكنولوجيا':'مجتمع المنصورة للتكنولوجيا والأعمال');
$pageTitle=$headline.' · MTC Connect';
$description=$isShared?$summary:($registration?'سجّل في MTC Connect وعرّف المجتمع بخبرتك والخدمات وفرص التعاون اللي بتدور عليها. العضوية من سن ١٨ سنة.':Str::limit(Str::squish(($site['intro']['visible']??false)?$site['intro']['body']:siteDefaults()['intro']['body']),170));
$canonical=$isShared?$shareUrl:url($registration?'/register':'/');
$ogImage=$isShared?$image:url($registration?'/assets/share-register.jpg':'/assets/share-community.jpg');
$alt=$isShared?'كارت مشاركة · '.$title:'MTC Connect · '.$headline;
$org=['@type'=>'Organization','@id'=>url('/').'#community','name'=>'Mansoura Tech Community','alternateName'=>'مجتمع المنصورة للتكنولوجيا','url'=>url('/'),'logo'=>url('/assets/icon-512.png')];
$structured=$landing?['@context'=>'https://schema.org','@graph'=>[$org,['@type'=>'WebSite','name'=>'MTC Connect','url'=>url('/'),'publisher'=>['@id'=>$org['@id']],'inLanguage'=>'ar-EG']]]:null;
if($isProfile && $indexed && isset($profile['name'])){
 $structured=['@context'=>'https://schema.org','@type'=>'ProfilePage','url'=>$canonical,'mainEntity'=>array_filter(['@type'=>'Person','name'=>$profile['name'],'jobTitle'=>$profile['role']??null,'image'=>$profile['picture']??null,'description'=>$profile['bio']??null])];
}
@endphp
<title>{{$pageTitle}}</title>
<link rel="canonical" href="{{$canonical}}">
<meta name="description" content="{{$description}}">
<meta property="og:type" content="{{$isProfile?'profile':'website'}}">
<meta property="og:locale" content="ar_EG">
<meta property="og:site_name" content="MTC Connect">
<meta property="og:title" content="{{$pageTitle}}">
<meta property="og:url" content="{{$canonical}}">
<meta property="og:description" content="{{$description}}">
<meta property="og:image" content="{{$ogImage}}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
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
<title>@yield('title','مجتمع المنصورة للتكنولوجيا') · MTC Connect</title>
@endif
<meta name="robots" content="{{$discovery?'index, follow, max-image-preview:large':'noindex, nofollow'}}">
