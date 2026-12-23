<dialog id="{{$id}}" class="record" aria-labelledby="{{$id}}-title" @if($id==='compose' && old('token')) data-reopen @endif>
<div class="spread"><h2 id="{{$id}}-title">{{$heading}}</h2><button class="plain" data-dismiss type="button" aria-label="إغلاق">{{mtcIcon('x')}}</button></div>
<div class="stack">{{$slot}}</div>
</dialog>
