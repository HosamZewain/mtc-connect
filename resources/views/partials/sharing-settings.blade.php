@php
$enabled=(bool)$me->shareUrl();
$failed=old('sharing')==='yes';
$selected=$failed?(array)old('fields',[]):($me->share_fields??[]);
@endphp
<section class="panel stack" id="sharing">
<div class="spread"><h2>المشاركة العامة</h2><span class="tag {{$enabled?'mint':'gray'}}">{{$enabled?'مفعّلة':'مقفولة'}}</span></div>
@if($me->hidden)
<p>المشاركة العامة مقفولة. أظهر بروفايلك من إعدادات الظهور الأول.</p>
@else
@if($enabled)
<a dir="ltr" target="_blank" rel="noopener" href="{{$me->shareUrl()}}">{{$me->shareUrl()}} ↗</a>
@include('partials.share',['shareUrl'=>$me->shareUrl()])
@endif
<form class="stack" action="/settings/sharing" method="post">@csrf
<input type="hidden" name="sharing" value="yes">
<label class="check"><input type="checkbox" name="enabled" value="1" @checked($failed?old('enabled'):$enabled)>تفعيل رابط عام للبروفايل</label>
<p class="small">أي حد معاه اللينك يقدر يشوف الأجزاء اللي اخترتها وآخر تحديث منشور ليها، حتى من غير حساب. مواقع التواصل ممكن تحتفظ بنسخة من المعاينة بعد إيقاف الرابط.</p>
<div class="share-options stack">
@if(!$me->share_slug)
<label>عنوان الرابط الدائم (اختياري)<input name="slug" autocapitalize="none" spellcheck="false" dir="ltr" maxlength="48" placeholder="your-name" autocomplete="off" value="{{old('slug')}}"></label>
<small>هيظهر بعد <bdi>{{url('/u')}}/</bdi> حتى لو خفيت اسمك. سيبه فاضي عشان نختار عنوان عشوائي. بعد التفعيل العنوان ثابت.</small>
@else<small>الرابط المحجوز ليك <bdi>{{url('/u/'.$me->share_slug)}}</bdi></small>@endif
<h3>إيه اللي يظهر للزوّار؟</h3>
<div class="share-grid">
@foreach(\App\Support\PublicProfile::LABELS as $key=>$label)
<label class="check"><input type="checkbox" name="fields[]" value="{{$key}}" @checked(in_array($key,$selected,true))>{{$label}}</label>
@endforeach
</div>
@foreach(\App\Support\PublicProfile::links($me) as $key=>$link)
<label class="check"><input type="checkbox" name="fields[]" value="{{$key}}" @checked(in_array($key,$selected,true))><span><bdi>{{$link['label']}}</bdi> · <bdi>{{$link['url']}}</bdi></span></label>
@endforeach
<p class="small">بيانات التواصل والـCV واللقاءات والطلبات الخاصة أو المتوقفة مش بتظهر. راجع النصوص والروابط والصور اللي اخترتها قبل النشر.</p>
<label class="check"><input type="checkbox" name="featured" value="1" @checked($failed?old('featured'):$me->share_featured)>عرض البروفايل العام ضمن أعضاء الصفحة الرئيسية للزوار</label>
<label class="check"><input type="checkbox" name="indexed" value="1" @checked($failed?old('indexed'):$me->share_indexed)>السماح بالظهور في محركات البحث زي Google</label>
</div>
<button>حفظ إعدادات المشاركة</button>
</form>
@endif
</section>
