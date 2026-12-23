<form id="connect" class="panel stack" action="/connect/{{$person->id}}" method="post" @if(old('connect_form') && $errors->any()) data-reopen @endif>
@csrf<input type="hidden" name="connect_form" value="1">
<div class="spread"><h2 id="connect-title">طلب تواصل مع <bdi>{{$person->name}}</bdi></h2>
<button class="plain" type="button" aria-label="إغلاق" data-close-connect hidden>{{mtcIcon('x')}}</button></div>
<p class="small">اكتب من غير رقم أو إيميل. بيانات التواصل هتتشارك بعد القبول.</p>
@error('form')<p class="field-error">{{$message}}</p>@enderror
<label>سبب التواصل<input @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror required maxlength="120" name="reason" value="{{old('reason',is_string(request('reason'))?request('reason'):'')}}"></label>
@error('reason')<b id="reason-error" class="field-error">{{$message}}</b>@enderror
<label>إيه اللي حابب تناقشه؟<textarea @if(!old('kind')&&$errors->has('message')&&!$errors->has('reason')) aria-invalid="true" aria-describedby="message-error" @endif name="message" required minlength="10" maxlength="900">{{old('kind')?'':old('message')}}</textarea></label>
@if(!old('kind'))@error('message')<b id="message-error" class="field-error">{{$message}}</b>@enderror @endif
@include('partials.disclosure')
<button>{{mtcIcon('send')}} إرسال طلب التواصل</button></form>
<a class="btn mobile-connect" href="#connect" data-connect hidden>{{mtcIcon('user-plus')}} طلب تواصل</a>
