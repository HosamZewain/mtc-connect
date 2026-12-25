@php
use App\Support\PublicProfile;
$hasPublicLink = (bool) $u->shareUrl();
$currentAudience = $hasPublicLink ? 'public' : 'members';
$defaultAudience = $u->state === 'active' ? $currentAudience : 'public';
$retryPublish = old('previous_audience') === $currentAudience;
$choice = $retryPublish ? old('audience', $defaultAudience) : $defaultAudience;
$selection = $retryPublish ? (array)old('public_fields', []) : PublicProfile::PROFESSIONAL_FIELDS;
$eligibleLinks = PublicProfile::eligibleLinks($p['links']??[]);
$sharedLabels = collect($hasPublicLink ? $u->share_fields : PublicProfile::PROFESSIONAL_FIELDS)
    ->map(fn($key) => PublicProfile::LABELS[$key] ?? null)->filter();
$sharedLinks = $hasPublicLink ? collect($eligibleLinks)->only($u->share_fields) : collect();
$publicItems=collect($data['items'])->filter(fn($i)=>filled($i['description'])&&!$i['private']&&!$i['paused']);
$privateItems=collect($data['items'])->filter(fn($i)=>filled($i['description'])&&($i['private']||$i['paused']));
$visibleLinks=collect($p['links']??[])->filter(fn($l)=>filled($l['url'])&&$l['access']==='members');
@endphp
@if($missing)
<section class="panel stack compact remaining"><h2>قبل ما تنشر</h2>
@foreach($missing as $key=>$notes)<a href="/profile?tab={{$key}}">{{implode(' · ',$notes)}} {{mtcIcon('arrow-left')}}</a>@endforeach
</section>
@endif
<section class="panel stack" id="preview">
<div class="spread"><h2>اللي هيظهر للأعضاء</h2><a href="/profile?tab=basics">تعديل البيانات</a></div>
@if(!empty($p['cover']))<img src="/profile/files/cover?v={{imageVersion($p['cover'])}}" class="cover" alt="">@endif
<div class="line">
@if(!empty($p['picture']))<img class="avatar" src="/profile/files/picture?v={{imageVersion($p['picture'])}}&amp;size=avatar" alt="">@elseif(!empty($p['li_picture']))<img class="avatar" src="{{$p['li_picture']}}" referrerpolicy="no-referrer" alt="">@else<span class="avatar">{{mb_substr($data['name']??'',0,1)}}</span>@endif
<div><h2 dir="auto">{{$data['name']}}</h2><p>{{implode(' · ',array_filter([$p['role']??null,$p['city']??null]))}}</p></div></div>
<p class="copy" dir="auto">{{$p['bio']??''}}</p>
@if(isset($p['years']))<p>سنوات الخبرة · {{$p['years']}}</p>@endif
@if(!empty($p['time']))<p>التفرّغ · {{$p['time']}}</p>@endif
<div class="chips">@foreach($terms as $key=>$rows)@foreach($rows->whereIn('id',$p[$key]??[]) as $term)<span class="tag" dir="auto">{{$term->label}}</span>@endforeach @endforeach</div>
@foreach($publicItems as $item)
<div class="box stack compact"><div class="chips"><b>{{$item['side']==='offer'?'أقدر أقدم':'بدور على'}}</b>@if($item['kind'])<span class="tag">{{config('mtc.kind_labels')[$item['kind']]??$item['kind']}}</span>@endif @if($item['payment'])<span class="tag mint">{{payName($item['payment'])}}</span>@endif</div><p class="copy" dir="auto">{{$item['description']}}</p></div>
@endforeach
<div class="row">
@foreach($visibleLinks as $l)<a rel="noopener noreferrer" target="_blank" href="{{$l['url']}}">{{mtcIcon('link')}} {{$l['label']?:'Website'}}</a>@endforeach
@if(!empty($p['cv'])&&($p['cv_access']??'hidden')==='members')<a href="/profile/files/cv?v={{imageVersion($p['cv'])}}"  target="_blank" rel="noopener">CV</a>@endif
</div>
</section>
<details class="panel" open><summary>مراجعة الخصوصية وبيانات التواصل</summary>
<div class="stack compact"><small>التفاصيل دي ليك بس في المعاينة. WhatsApp والإيميل بيظهروا للطرف التاني بعد قبول التواصل.</small>
<bdi dir="ltr">{{internationalPhone($data['whatsapp'])??$data['whatsapp']}}</bdi><bdi>{{($p['contact']??null)?:$u->email}}</bdi>
@if(!empty($p['cv']))<p>CV · {{audienceName($p['cv_access']??'hidden')}} · <a href="/profile/files/cv?v={{imageVersion($p['cv'])}}" target="_blank" rel="noopener">راجع ملف الـCV قبل النشر</a></p>@endif
@foreach($p['links']??[] as $link)@if($link['url'])<p>{{$link['label']?:'Website'}} · {{audienceName($link['access'])}}</p>@endif @endforeach
@foreach($privateItems as $i)<p>{{$i['private']?'خاص':'متوقف'}} · {{$i['description']}}</p>@endforeach</div>
</details>
<form class="panel stack" method="post" action="/profile/publish">@csrf
<input type="hidden" name="revision" value="{{$revision}}">
<input type="hidden" name="previous_audience" value="{{$currentAudience}}">
<fieldset class="publish-audience">
    <legend>مين يقدر يشوف بروفايلك؟</legend>
    <div class="audience-options">
        <label>
            <input type="radio" name="audience" value="members" required @checked($choice==='members')>
            <span><strong>{{mtcIcon('users')}} لأعضاء الموقع فقط</strong>
            <small>{{$hasPublicLink?'هنوقف الرابط العام ونشيل البروفايل من واجهة الزوّار وخريطة الموقع.':'الأعضاء المقبولين بس يقدروا يفتحوا البروفايل الكامل بعد تسجيل الدخول.'}}</small></span>
        </label>
        <label>
            <input type="radio" name="audience" value="public" required @checked($choice==='public')>
            <span><strong>{{mtcIcon('globe')}} نشر عام</strong>
            <small>أي حد معاه الرابط يقدر يشوف البيانات العامة من غير حساب.</small></span>
        </label>
    </div>
    <div class="audience-summary">
        <small>مع النشر العام هتظهر تلقائيًا المناسبات المؤكدة، ونماذج الأعمال المتاحة للأعضاء، والشركات المنشورة بشعاراتها، وملخصات الفرص المفتوحة.</small>
        @if($hasPublicLink)
            <strong>بياناتك المختارة للرابط العام</strong>
            <p>{{$sharedLabels->implode('، ')}}</p>
            @foreach($sharedLinks as $link)<bdi dir="ltr">{{$link['url']}}</bdi>@endforeach
            <a href="/settings#sharing">تعديل بيانات المشاركة العامة</a>
        @else
            <strong>البيانات اللي هتظهر للعامة</strong>
            <small>شيل العلامة من أي حاجة مش عايزها تظهر. اختار على الأقل الاسم أو المسمى الوظيفي أو النبذة.</small>
            <div class="audience-fields">
            @foreach(PublicProfile::LABELS as $key=>$label)
                <label><input type="checkbox" name="public_fields[]" value="{{$key}}" @checked(in_array($key,$selection,true))>{{$label}}</label>
            @endforeach
            </div>
            @foreach($eligibleLinks as $key=>$link)
                <label class="check"><input type="checkbox" name="public_fields[]" value="{{$key}}" @checked(in_array($key,$selection,true))><bdi dir="ltr">{{$link['url']}}</bdi></label>
            @endforeach
            <small>البيانات اللي بتختارها هتظهر لما تضيفها. طلبات التعاون الخاصة والمتوقفة وقائمة الانتظار مش بتظهر.</small>
            @if($u->share_slug)
                <bdi dir="ltr">{{url('/u/'.$u->share_slug)}}</bdi>
            @else
                <label class="audience-slug">عنوان الرابط العام (اختياري)
                    <span dir="ltr"><bdi>{{url('/u')}}/</bdi><input type="text" name="slug" aria-label="عنوان الرابط العام" dir="ltr" placeholder="your-name" maxlength="48" autocomplete="off" autocapitalize="none" value="{{old('slug')}}"></span>
                </label>
                <small>سيبه فاضي عشان نختار عنوان عشوائي. العنوان ثابت بعد الحفظ.</small>
            @endif
            <small>تقدر تفعّل الظهور في محركات البحث والصفحة الرئيسية من إعدادات المشاركة بعد تفعيل العضوية.</small>
        @endif
    </div>
</fieldset>
@if($u->state!=='active')
@php($automatic=\App\Support\Membership::autoAccepts($u))
<small>كارتك هيظهر للمسجّلين في دليل الأعضاء بعد التفعيل. رقم الموبايل والإيميل والـCV مش بيظهروا على الرابط العام.</small>
<input type="hidden" name="membership_mode" value="{{$automatic?'automatic':'manual'}}">
<label class="check"><input required type="checkbox" name="consent" value="1">{{$automatic?'موافق على تفعيل عضويتي ونشر البروفايل فورًا حسب اختياري.':'موافق على نشر البروفايل حسب اختياري بعد موافقة الإدارة.'}}</label>
@elseif($u->hidden)
<p>بروفايلك مخفي حاليًا. اختيار الجمهور هيتطبّق لو اخترت «نشر وإظهار البروفايل» بس.</p>
<label class="check"><input type="checkbox" name="available" value="1" @checked($u->available)>متاح لاستقبال طلبات تواصل</label>
@endif
<div class="editor-actions">
<button name="visibility" value="visible" @disabled(count($missing))>{{mtcIcon('send')}} {{$u->state!=='active'?($automatic?'تفعيل العضوية ونشر البروفايل':'إرسال للمراجعة والنشر'):($u->hidden?'نشر وإظهار البروفايل':($canRepublish?'حفظ ونشر التعديلات':'نشر البروفايل'))}}</button>
@if($u->state==='active'&&$u->hidden)<button class="outline" name="visibility" value="hidden" @disabled(count($missing))>تحديث مع إبقاء البروفايل مخفي</button>@endif
<a href="{{$exit}}" class="textlink">الخروج بدون نشر</a></div>
</form>
