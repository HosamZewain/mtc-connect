@if(!empty($pendingSections))
<aside class="box spread" role="status" aria-label="تعديلات غير منشورة">
    <div>
        <strong class="line">{{mtcIcon('clock-3')}} عندك تعديلات لسه ما اتنشرتش</strong>
        <small class="muted">
            @if($pendingSections === ['الـCV'])
                عندك تعديل على الـCV محفوظ في المسودة.
            @else
                الأقسام المعدّلة · {{implode('، ', $pendingSections)}}
            @endif
        </small>
    </div>
    @if(!($reviewing ?? false))
        <a class="textlink" href="/profile?tab=review" @if($editing ?? false) data-tab="review" @endif>{{($editing ?? false) ? 'راجع المطلوب وانشر' : 'راجع التعديلات وانشرها'}} {{mtcIcon('arrow-left')}}</a>
    @endif
</aside>
@endif
