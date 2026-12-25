@if(!empty($event->map_url))
<a class="line event-map" href="{{ $event->map_url }}" target="_blank" rel="noopener noreferrer" title="افتح المكان على الخريطة">
    {{ mtcIcon('map-pin') }} <bdi>{{ $event->place }}</bdi>
</a>
@else
<div class="line">{{ mtcIcon('map-pin') }} <bdi>{{ $event->place }}</bdi></div>
@endif
