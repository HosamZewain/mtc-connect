<div class="spread">
    <span class="tag mint">
        {{mtcIcon('user-check')}}
        @if($past ?? false)
            {{isset($event->actual_attendance) ? 'الحضور الفعلي · '.number_format($event->actual_attendance) : 'لقاء سابق'}}
        @else
            أكّدوا الحضور · {{number_format($event->confirmed_count)}}@if($event->capacity !== null) من {{number_format($event->capacity)}}@endif
        @endif
    </span>
    <span class="tag gray event-views">{{mtcIcon('eye')}} <b>{{number_format($event->view_count)}}</b> مشاهدة</span>
</div>
