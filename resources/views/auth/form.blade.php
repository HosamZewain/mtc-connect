@extends('layout')
@section('title','حسابك')
@section('content')
@php
$mode=str_starts_with($mode,'reset/')?'reset':$mode;
$field=static fn($value)=>is_string($value)?$value:'';
$titles=['login'=>'أهلاً بعودتك','register'=>'انضم للمجتمع','forgot'=>'استعادة كلمة المرور','reset'=>'كلمة مرور جديدة'];
@endphp
<form class="panel stack auth" action="/{{$mode}}" method="post">@csrf
<h1>{{$titles[$mode]}}</h1>
@if(in_array($mode,['login','register'])&&config('services.linkedin-openid.client_id')&&config('services.linkedin-openid.client_secret')&&!($li??false))
<a class="btn outline" href="/linkedin"><b dir="ltr">LinkedIn</b> تابع عبر لينكدإن</a><hr>
@endif
@if($mode==='register')
@if(!config('mtc.registration'))<div class="notice">التقديم متوقف مؤقتًا.</div>@endif
<p>من سن ١٨ سنة تقدر تسجّل وتتصفح الموقع وتشارك في المناسبات. عشان تفتح بروفايلات الأعضاء، كمّل بروفايلك وانشره. {{\App\Support\Membership::automatic()?'عضويتك هتتفعل تلقائيًا لما تكمّل بروفايلك وتنشره.':'العضوية بتتفعل بعد مراجعة الإدارة.'}}</p>
<label>الاسم<input name="name" autocomplete="name" required maxlength="90" value="{{$field(old('name',$li['name']??''))}}"></label>
@if(!empty($li['picture']))<label class="check"><input name="use_picture" type="checkbox" checked><img class="avatar" src="{{$li['picture']}}" alt=""> استخدم صورتي من LinkedIn</label>@endif
@include('partials.account-basics', ['fields'=>\App\Support\MemberBasics::FIELDS])
<label>تاريخ الميلاد<input type="date" name="birthday" value="{{$field(old('birthday'))}}" max="{{today()->subYearsNoOverflow(18)->toDateString()}}" required></label><small class="muted">تاريخ ميلادك وسنك مش ظاهرين للأعضاء.</small>
@endif
<label>البريد الإلكتروني<input dir="ltr" type="email" required autocomplete="email" name="email" value="{{$field(old('email',$li['email']??request('email')))}}"></label>
@if($mode==='reset')<input type="hidden" name="token" value="{{request()->route('token')}}">@endif
@if($mode==='login'||$mode==='reset'||($mode==='register'&&!$li))
<label>كلمة المرور<input dir="ltr" name="password" type="password" required autocomplete="{{$mode==='login'?'current-password':'new-password'}}" @if($mode!=='login') minlength="{{ \App\Models\User::PASSWORD_MIN_LENGTH }}" @endif></label>
@if($mode!=='login')<small class="muted">٦ أحرف على الأقل</small><label>أعد كتابة كلمة المرور<input dir="ltr" name="password_confirmation" type="password" required autocomplete="new-password"></label>@endif
@endif
@if($mode==='register')
<details><summary>قواعد المجتمع والخصوصية</summary><p>استخدم بيانات صحيحة واحترم خصوصية الأعضاء. ممنوع جمع بيانات الناس أو إرسال رسائل مزعجة. كارتك في الدليل بيظهر للمسجّلين بعد النشر، والبروفايل الكامل للأعضاء المقبولين بس، وبعد قبول طلب التواصل بتتشارك بيانات واتساب والإيميل بين الطرفين. تقدر تبلغ عن أي مخالفة أو تطلب حذف حسابك من الإعدادات.</p></details>
<small class="muted">رقمك مش ظاهر للعامة. لما تأكّد حضورك في مناسبة، مدير المنصة يقدر يشوف بيانات التواصل والمسمى الوظيفي وينزّلهم لتنظيم اللقاء.</small>
<label class="check"><input type="checkbox" required name="agree" value="1" @checked(old('agree')==='1')>موافق على قواعد المجتمع والخصوصية</label>
@endif
@if(in_array($mode, ['login', 'register']))
<div class="spread">
    <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember') === '1') @if(!session()->hasOldInput()) data-pwa-default @endif>خلّيني مسجّل على الجهاز ده</label>
    @if($mode==='login')<a href="/forgot">نسيت كلمة المرور؟</a>@endif
</div>
@endif
<button>{{$mode==='login'?'تسجيل الدخول':($mode==='forgot'?'إرسال رابط الاستعادة':($mode==='reset'?'حفظ كلمة المرور':'إنشاء حساب'))}} {{mtcIcon('arrow-left')}}</button>
@if($mode==='login')<a href="/register">أول مرة هنا؟ انضم للمجتمع</a>@else<a href="/login">عندك حساب؟ سجّل دخولك</a>@endif
</form>
@endsection
