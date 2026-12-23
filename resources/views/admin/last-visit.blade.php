<small class="muted line">{{mtcIcon('clock-3')}} آخر زيارة
@if($person->last_visit_at)
<time datetime="{{$person->last_visit_at->toIso8601String()}}" title="بتوقيت القاهرة">{{startsOn($person->last_visit_at)}}</time>
@else
غير مسجلة
@endif
</small>
