@once
@push('scripts')
<script src="/assets/sharing.js?v=1" defer></script>
@endpush
@endonce
<div class="share-box" data-share-url="{{$shareUrl}}">
<div class="row">
<button class="soft" type="button" dir="auto" data-share>{{mtcIcon('share-2')}} {{$shareLabel??'Share Profile'}}</button>
<button class="outline" type="button" dir="auto" data-copy>{{mtcIcon('copy')}} {{isset($shareLabel)?'نسخ الرابط':'Copy Link'}}</button>
@if($manage??false)<a class="textlink" href="/settings#sharing">إعدادات المشاركة</a>@endif
</div>
<div hidden class="share-other">
<div class="row">
<a target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/sharer/sharer.php?u={{rawurlencode($shareUrl)}}">Facebook</a>
<a target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{rawurlencode($shareUrl)}}">WhatsApp</a>
<a target="_blank" rel="noopener noreferrer" href="https://www.linkedin.com/sharing/share-offsite/?url={{rawurlencode($shareUrl)}}">LinkedIn</a>
</div>
<input readonly dir="ltr" value="{{$shareUrl}}" aria-label="رابط المشاركة">
</div>
<small role="status"></small>
</div>
