@once
@push('scripts')
<script src="/assets/sharing.js?v=4" defer></script>
@endpush
@endonce
@php($profileMenu = $profileMenu ?? false)
<div class="share-box" data-share-url="{{$shareUrl}}" data-share-title="{{$shareTitle ?? 'DTC Connect'}}" @if($profileMenu) data-profile-menu @endif>
@if($profileMenu)
<a dir="ltr" class="profile-url" href="{{$shareUrl}}" target="_blank" rel="noopener noreferrer">{{$shareUrl}} {{mtcIcon('arrow-up-left')}}</a>
@endif
<div class="row">
@if($profileMenu)
<button type="button" title="Copy Link" data-copy>{{mtcIcon('copy')}} نسخ رابط البروفايل العام</button>
<button class="soft" type="button" title="Share Profile" data-share hidden>{{mtcIcon('share-2')}} مشاركة من الجهاز</button>
@else
<button class="soft" type="button" dir="ltr" data-share>{{mtcIcon('share-2')}} {{$shareLabel ?? 'Share Profile'}}</button>
<button class="outline" type="button" dir="ltr" data-copy>{{mtcIcon('copy')}} Copy Link</button>
@if($manage??false)<a class="textlink" href="/settings#sharing">إعدادات المشاركة</a>@endif
@endif
</div>
<small role="status"></small>
<div @if(!$profileMenu) hidden @endif class="share-other">
@if($profileMenu)<b>مشاركة على</b>@endif
<div class="row">
<a target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u={{rawurlencode($shareUrl)}}">@if($profileMenu){{mtcIcon('facebook')}} @endif Facebook</a>
<a target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{rawurlencode($shareUrl)}}">@if($profileMenu){{mtcIcon('messages-square')}} @endif WhatsApp</a>
<a target="_blank" rel="noopener noreferrer" href="https://www.linkedin.com/sharing/share-offsite/?url={{rawurlencode($shareUrl)}}">@if($profileMenu){{mtcIcon('linkedin')}} @endif LinkedIn</a>
</div>
<input @if($profileMenu) hidden @endif readonly dir="ltr" value="{{$shareUrl}}" aria-label="رابط المشاركة">
</div>
</div>
