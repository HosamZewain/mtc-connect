<section class="panel stack">
    <div class="spread"><h2>{{mtcIcon('phone')}} بيانات التواصل</h2><span class="tag gray">لمدير المنصة فقط</span></div>
    <div class="box spread">
        <div>
            <small class="muted">رقم الموبايل</small>
            @if($mobile)
                <div><a href="tel:{{$mobile}}"><bdi dir="ltr">{{$mobile}}</bdi></a></div>
            @elseif(filled($person->whatsapp))
                <div><bdi dir="ltr">{{$person->whatsapp}}</bdi> · رقم غير صالح</div>
            @else
                <div>غير مسجّل</div>
            @endif
        </div>
        @if($mobile)
            <a class="btn soft" href="https://wa.me/{{ltrim($mobile,'+')}}" target="_blank" rel="noopener noreferrer">{{mtcIcon('messages-square')}} WhatsApp</a>
        @endif
    </div>
    <div class="grid two">
        <div>
            <small class="muted">إيميل الحساب</small>
            @if($person->email && !str_ends_with($person->email,'@mtc.invalid'))
                <div><a href="mailto:{{$person->email}}"><bdi dir="ltr">{{$person->email}}</bdi></a></div>
            @else<div>غير مسجّل</div>@endif
        </div>
        <div>
            <small class="muted">إيميل التواصل</small>
            @if($person->p('contact'))
                <div><a href="mailto:{{$person->p('contact')}}"><bdi dir="ltr">{{$person->p('contact')}}</bdi></a></div>
            @else<div>مفيش إيميل منفصل</div>@endif
        </div>
    </div>
</section>
<section class="panel stack">
    <div class="spread"><h2>{{mtcIcon('calendar-check')}} تسجيلات اللقاءات</h2><span class="tag">{{$registrations->count()}}</span></div>
    @forelse($registrations as $event)
        <div class="box stack compact">
            <div class="spread">
                <a href="/events/{{$event->id}}"><bdi>{{$event->title}}</bdi></a>
                <span class="tag {{$event->state==='confirmed'?'mint':'gray'}}">{{['waiting'=>'في الانتظار','maybe'=>'يمكن أحضر','declined'=>'مش هحضر','confirmed'=>'مؤكد'][$event->state]}}</span>
            </div>
            <small class="muted">{{startsOn($event->starts)}}</small>
            @if(!$mobile && $event->state==='waiting' && now()->lt($event->starts))
                <small class="field-error">الترقية متوقفة لحد ما العضو يسجّل رقم موبايل صحيح.</small>
            @endif
        </div>
    @empty
        <p class="muted">مفيش تسجيلات ظاهرة للعضو.</p>
    @endforelse
</section>
<section class="panel stack">
    <h2>{{mtcIcon('circle-user-round')}} بيانات الحساب</h2>
    <div class="grid three">
        @foreach([
            'تاريخ التسجيل'=>$person->created_at ? startsOn($person->created_at) : 'غير مسجّل',
            'تاريخ قبول العضوية'=>$person->joined_at ? startsOn($person->joined_at) : 'لم تُقبل بعد',
            'تاريخ الميلاد'=>$person->birthday ? memberDate($person->birthday) : 'غير مسجّل',
            'نوع الحساب'=>$person->super ? 'مدير المنصة' : ($person->permissions ? 'مشرف' : 'عضو'),
            'تأكيد الإيميل'=>$person->email_verified_at ? startsOn($person->email_verified_at) : 'غير مؤكّد',
            'ربط LinkedIn'=>$person->linkedin_id ? 'مرتبط' : 'غير مرتبط',
            'الظهور في الدليل'=>$person->state==='active' && !$person->hidden ? 'ظاهر' : 'غير ظاهر',
            'طلبات التواصل'=>$person->available ? 'مفتوحة' : 'متوقفة',
            'المسودة'=>$hasDraft ? 'فيه تعديلات غير منشورة' : 'لا توجد',
            'مشاهدات البروفايل'=>number_format($person->profile_views ?? 0),
            'جهات الاتصال'=>number_format($connections).($person->hide_connections ? ' · القائمة مخفية' : ''),
            'المشاركة العامة'=>$person->shareUrl() ? ($person->share_indexed ? 'مفعّلة مع الفهرسة' : 'مفعّلة بدون فهرسة') : 'متوقفة',
        ] as $label=>$value)
            <div><small class="muted">{{$label}}</small><div>{{$value}}</div></div>
        @endforeach
    </div>
    @if($person->shareUrl())<a href="{{$person->shareUrl()}}">فتح البروفايل العام</a>@endif
    @if($person->permissions)
        <div class="chips"><b>الصلاحيات</b>@foreach($person->permissions as $permission)<span class="tag">{{config('mtc.roles.'.$permission,$permission)}}</span>@endforeach</div>
    @endif
</section>
