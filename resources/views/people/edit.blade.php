@extends('layout')
@section('title','بروفايلي')
@push('head')
<link rel="stylesheet" href="/assets/profile.css?v=5">
<script src="/assets/profile.js?v=10" defer></script>
@endpush
@section('content')
@php
$keys=array_keys($tabs);
$pos=array_search($tab,$keys,true);
$next=$keys[$pos+1]??null;
$previous=$keys[$pos-1]??null;
@endphp
<div class="editor stack">
<header class="spread">
<div><h1>{{$u->state==='active'?'تعديل البروفايل':'عرّفنا بنفسك'}}</h1>
<p class="small">{{$canRepublish?'تقدر تنشر من أي خطوة أو تحفظ مسودة وتكمّل بعدين.':'المطلوب «بياناتي» و«التعاون» بس. راجع بياناتك من «النشر» وابعتها للإدارة.'}}</p></div>
@if($draft)<span class="tag mint" id="draft-label">{{mtcIcon('circle-check')}} مسودة محفوظة</span>@else<span class="tag" id="draft-label">خطوة {{$pos+1}} من {{count($keys)}}</span>@endif
</header>
@if($u->state==='active')<div class="spread"><a href="/profile/work" class="textlink">{{mtcIcon('images')}} إدارة نماذج الأعمال</a><a href="/people/{{$u->id}}?preview=1" class="textlink">{{mtcIcon('eye')}} معاينة البروفايل المنشور</a></div>@endif
@if($u->review_note&&$u->state==='revise')<div class="notice">{{$u->review_note}}</div>@endif
<nav class="profile-tabs" aria-label="أقسام البروفايل">
@foreach($tabs as $key=>[$name,$icon])
<a href="/profile?tab={{$key}}" data-tab="{{$key}}" @if(isset($missing[$key])&&in_array($key,$data['saved'])) class="incomplete" aria-label="{{$name}} · ناقص بيانات" @endif @if($tab===$key) aria-current="step" @endif>
{{mtcIcon(in_array($key,$data['saved'])&&!isset($missing[$key])&&$tab!==$key?'circle-check':$icon)}} <span>{{$name}}</span></a>
@endforeach</nav>
@include('partials.unpublished-profile', ['editing'=>true, 'reviewing'=>$tab==='review'])
@if($tab!=='review'&&$draft)
@if(!$missing&&!$canRepublish)<a class="textlink" data-tab="review" href="/profile?tab=review">راجع المطلوب وانشر {{mtcIcon('arrow-left')}}</a>
@elseif(isset($missing[$tab])&&in_array($tab,$data['saved']))<small class="pending-note">المسودة محفوظة، وقبل النشر {{implode(' · ',$missing[$tab])}}</small>@endif
@endif
@if($tab==='review')
@include('people.review')
@else
<form method="post" action="/profile?tab={{$tab}}" enctype="multipart/form-data" class="panel stack editor-form" id="profile">
@csrf
<input type="hidden" name="tab" value="{{$tab}}">
<input type="hidden" name="revision" value="{{$revision}}">
@if($tab==='basics')
<div class="spread"><h2>بياناتك الأساسية</h2><small class="muted">* مطلوب عند النشر</small></div>
<div class="grid two">
<label>الاسم *<input name="name" maxlength="90" autocomplete="name" dir="auto" value="{{old('name',$data['name'])}}"></label>
<label>المسمى الوظيفي *<input name="role" autocomplete="organization-title" maxlength="90" dir="auto" value="{{old('role',$p['role']??'')}}" placeholder="CTO, Founder, CEO…" list="roles"></label>
<datalist id="roles">@foreach(['CTO','CEO','COO','CFO','Founder','Co-Founder','VP of Engineering','Engineering Manager','Product Manager','Software Engineer','Marketing Director'] as $role)<option value="{{$role}}"></option>@endforeach</datalist>
</div>
<label>نبذة قصيرة عنك *<textarea name="bio" maxlength="900" rows="3" dir="auto" placeholder="بتشتغل في إيه وإيه أكتر حاجة عندك خبرة فيها؟">{{old('bio',$p['bio']??'')}}</textarea></label>
<div class="grid two">
<label>المدينة<input name="city" maxlength="90" value="{{old('city',$p['city']??'')}}"></label>
<div>
<label>رقم الموبايل (WhatsApp) *<input dir="ltr" autocomplete="tel" type="tel" inputmode="tel" placeholder="01XXXXXXXXX" name="whatsapp" value="{{old('whatsapp',$data['whatsapp'])}}" aria-describedby="phone-info" @error('whatsapp') aria-invalid="true" autofocus @enderror></label>
<small id="phone-info" class="muted">@error('whatsapp')<b class="field-error">{{$message}}</b>@else هنضيف كود مصر <bdi dir="ltr">+20</bdi> تلقائيًا. لو الرقم من دولة تانية، ابدأ بـ <bdi dir="ltr">+</bdi> أو <bdi dir="ltr">00</bdi>. @enderror</small>
</div></div>
<label>إيميل التواصل<input dir="ltr" type="email" name="contact" maxlength="150" placeholder="{{$u->email}}" value="{{old('contact',$p['contact']??'')}}"></label>
<small class="muted">لو سيبته فاضي هنستخدم إيميل الحساب. رقمك وإيميلك بيظهروا بعد قبول طلب التواصل.</small>
@elseif($tab==='experience')
<div><div class="spread"><h2>خبرتك ومجالك</h2><span class="tag gray">الكل اختياري</span></div>
<p>اختار اللي يناسبك بس. تقدر تعدّي الخطوة دي بالكامل.</p></div>
<div class="grid two"><label>سنوات الخبرة<input name="years" type="number" min="0" max="90" placeholder="مثلاً 12" value="{{old('years',$p['years']??'')}}"></label>
<label>وقت مناسب للتعاون<input name="time" maxlength="100" placeholder="مثلاً ساعتين في الأسبوع" value="{{old('time',$p['time']??'')}}"></label></div>
<div class="term-groups">
@foreach(config('mtc.categories') as $key=>$label)
@php($selected=$errors->any()&&old('tab')==='experience'?(array)old($key,[]):($p[$key]??[]))
<details class="term-group" @if($errors->has($key.'.*')) open @endif>
<summary><span><b lang="en" dir="ltr">{{$label}}</b> <small class="muted">{{['field'=>'المجالات','specialty'=>'التخصصات','skill'=>'المهارات','industry'=>'القطاعات'][$key]}}</small></span>
<span class="line"><span class="tag gray term-count">{{count($selected)?:'اختياري'}}</span>{{mtcIcon('chevron-down')}}</span></summary>
<div class="term-body stack compact">
<input type="search" autocomplete="off" data-term-search aria-label="بحث في {{$label}}" placeholder="ابحث بالعربي أو بالإنجليزي">
<div class="term-choices" dir="ltr">
@foreach($terms->get($key,[]) as $term)<label data-alias="{{$term->alias}}"><input type="checkbox" name="{{$key}}[]" value="{{$term->id}}" @checked(in_array($term->id,$selected))><span>{{$term->label}}</span></label>@endforeach
</div><small class="no-terms" hidden>مفيش نتائج. تقدر تقترح إضافة تحت.</small></div></details>
@endforeach
</div>
@elseif($tab==='collaboration')
<div><h2>أقدر أقدم إيه وبدور على إيه؟</h2><p>عند النشر يكفي عرض واحد أو احتياج واحد. ممكن تختار «خاص بيا» لأي احتياج.</p></div>
<div id="items" class="stack">@foreach(old('items',$data['items']?:[['side'=>'offer']]) as $i=>$it)@include('partials.item')@endforeach</div>
<template id="items-tpl">@include('partials.item',['i'=>'__INDEX__','it'=>[]])</template>
<button type="button" data-add="items" class="soft">{{mtcIcon('plus')}} أضف خدمة أو احتياج</button>
@elseif($tab==='files')
<div class="spread"><h2>الصور والـCV</h2><span class="tag gray">اختياري</span></div>
@foreach(['picture'=>'Profile Photo','cover'=>'Cover Photo','cv'=>'CV · PDF'] as $f=>$txt)
<div class="file-entry stack compact">
<div class="spread"><b dir="ltr">{{$txt}}</b><small class="muted">حتى {{['cv'=>5,'picture'=>3,'cover'=>4][$f]}} MB</small></div>
@if(!empty($p[$f])||($f==='picture'&&!empty($p['li_picture'])))
<div class="spread">
@if(!empty($p[$f]))<a href="/profile/files/{{$f}}?v={{imageVersion($p[$f])}}" target="_blank" rel="noopener">{{mtcIcon('eye')}} معاينة الملف</a>@endif
<label class="check"><input type="checkbox" name="remove_{{$f}}">إزالة الملف</label></div>@endif
<input type="file" aria-label="{{$txt}}" name="{{$f}}" accept="{{$f==='cv'?'application/pdf':'image/png,image/jpeg,image/webp'}}">
@if($f==='cv')
<a data-selected-cv hidden target="_blank" rel="noopener">معاينة الـCV المختار قبل الحفظ</a>
@if(!$canRepublish)<small>حفظ الملف بيعدّل المسودة بس. عشان يظهر التعديل على البروفايل، كمّل لخطوة «النشر».</small>@endif
<label>مين يشوف الـCV؟<select name="cv_access">@foreach(config('mtc.audience') as $k=>$v)<option value="{{$k}}" @selected(old('cv_access',$p['cv_access']??'hidden')===$k)>{{$v}}</option>@endforeach</select></label>@endif
</div>@endforeach
@elseif($tab==='links')
<div><div class="spread"><h2 dir="ltr">Website &amp; Social Links</h2><span class="tag gray">اختياري</span></div><p>حدّد مين يقدر يفتح كل رابط. خلي بالك من بيانات التواصل المكتوبة على صفحاتك.</p></div>
<div id="links" class="stack">@foreach(old('links',($p['links']??[])?:[['label'=>'Website']]) as $i=>$it)@include('partials.link')@endforeach</div>
<template id="links-tpl">@include('partials.link',['i'=>'__INDEX__','it'=>[]])</template>
<button type="button" data-add="links" class="soft">{{mtcIcon('plus')}} أضف رابط</button>
@endif
@if($canRepublish)
<small class="muted" id="publish-help">«حفظ ومتابعة» و«حفظ وخروج» بيحفظوا مسودة بس. {{ $u->hidden ? 'تحديث البروفايل هيطبّق كل التعديلات وهيفضل مخفي.' : 'النشر هيطبّق كل التعديلات بنفس الجمهور الحالي. لتغيير الجمهور، افتح خطوة «النشر».' }}</small>
@endif
<div class="editor-actions">
<button @class(['outline'=>$canRepublish]) name="goto" value="{{$next}}">حفظ ومتابعة {{mtcIcon('arrow-left')}}</button>
<button class="plain" name="goto" value="exit">حفظ وخروج</button>
@if($canRepublish)
<button type="submit" class="publish-changes" name="publish_changes" value="1" formaction="/profile/publish" aria-describedby="publish-help">
    {{mtcIcon('send')}} {{$u->hidden?'حفظ التعديلات مع إبقاء البروفايل مخفي':'حفظ ونشر التعديلات'}}
</button>
@endif
</div>
</form>
@if($tab==='experience' && $me->state==='active')
<details class="panel suggest"><summary>مش لاقي اختيار مناسب؟ اقترح إضافة</summary><form action="/suggest" method="post" class="stack">@csrf<small>احفظ تغييراتك قبل إرسال اقتراح منفصل للإدارة.</small><select name="kind">@foreach(config('mtc.categories') as $k=>$txt)<option value="{{$k}}">{{$txt}}</option>@endforeach</select><input name="label" placeholder="اكتب المصطلح بالإنجليزي" required maxlength="80"><button>إرسال الاقتراح</button></form></details>
@endif
@endif
</div>
@endsection
