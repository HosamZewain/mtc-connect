@php
    $total = $stats['totals'];
    $parts = $stats['breakdown'];
    $days = $stats['days'];
    $peak = max(1,max($stats['series']));
    $publishedRate = $total['registered'] ? round(100*$total['published']/$total['registered'],1) : 0;
    $tiles = [
        ['users','الحسابات المسجلة',$total['registered'],'كل حالات العضوية',''],
        ['user-check','البروفايلات المنشورة',$total['published'],'ظاهرة في دليل الأعضاء','?state=visible'],
        ['pencil','لم يرسلوا البروفايل',$parts['registered']+$parts['saved'],'بما فيها المسودات','?state=draft'],
        ['clock-3','قيد المراجعة',$parts['pending'],'طلبات عضوية','?state=pending'],
    ];
    $labels = ['registered'=>'سجّل فقط','saved'=>'حفظ مسودة','pending'=>'قيد المراجعة','revise'=>'مطلوب استكمال','visible'=>'منشور في الدليل','hidden'=>'مقبول ومخفي','suspended'=>'موقوف','rejected'=>'مرفوض'];
    $groups = [
        ['network','التواصل والتعاون',[
            'اتصالات مقبولة'=>$stats['connections']->get('accepted',0),
            'طلبات تواصل معلّقة'=>$stats['connections']->get('pending',0),
            'خدمات ظاهرة'=>$stats['listings']->get('offer',0),
            'احتياجات ظاهرة'=>$stats['listings']->get('need',0),
        ]],
        ['briefcase-business','الشركات والفرص',[
            'شركات منشورة'=>$total['companies'],
            'فرص مفتوحة'=>$total['opportunities'],
            'رسائل اهتمام بالفرص'=>$stats['interests'],
        ]],
        ['calendar-days','المناسبات',[
            'كل المناسبات المنشورة'=>$total['events'],
            'مناسبات قادمة'=>$stats['nextEvents'],
            'هحضر · القادمة'=>$stats['responses']->get('confirmed',0),
            'يمكن أحضر · القادمة'=>$stats['responses']->get('maybe',0),
        ]],
    ];
@endphp
<div class="dashboard">
    <div class="dash-kpis">
    @foreach($tiles as [$icon,$title,$n,$hint,$suffix])
        <div class="panel dash-kpi">
            <span class="dash-icon">{{mtcIcon($icon)}}</span>
            <span>{{$title}}</span>
            <strong>{{number_format($n)}}</strong>
            <small>{{$hint}}</small>
            @if($u->super)<a href="/admin/members{{$suffix}}" aria-label="عرض {{$title}}">{{mtcIcon('arrow-left')}}</a>@endif
        </div>
    @endforeach
    </div>
    <div class="dash-overview">
        <section class="panel dash-growth" id="registrations">
            <div class="spread">
                <h3>التسجيلات الجديدة</h3>
                <nav aria-label="فترة التسجيلات">
                @foreach([7=>'٧ أيام',30=>'٣٠ يوم'] as $range=>$label)
                    <a href="/admin/dashboard?days={{$range}}#registrations" @if($range===$days) aria-current="true" @endif>{{$label}}</a>
                @endforeach
                </nav>
            </div>
            <p><strong>{{number_format(array_sum($stats['series']))}}</strong> تسجيل خلال الفترة</p>
            <div class="dash-chart days-{{$days}}" dir="ltr" aria-label="التسجيلات اليومية">
            @foreach($stats['series'] as $day=>$n)
                <div class="dash-day" tabindex="0" aria-label="{{memberDate($day)}} · {{$n}} تسجيل">
                    <div class="dash-track"><span style="height:{{round(100*$n/$peak,2)}}%">@if($days===7)<b>{{$n}}</b>@endif</span></div>
                    <small>@if($days===7 || $loop->first || $loop->last || ($loop->iteration%7===0 && $loop->remaining>=4)){{(int)substr($day,-2)}}@endif</small>
                    <span class="dash-tip" dir="rtl">{{memberDate($day)}} · {{$n}}</span>
                </div>
            @endforeach
            </div>
            <div class="spread dash-period"><time>{{memberDate(array_key_first($stats['series']))}}</time><span>حتى اليوم</span></div>
            <div class="dash-recent">{{mtcIcon('clock-3')}} <span>حسابات زارت الموقع خلال الفترة</span><b>{{number_format($stats['recent'])}}</b></div>
        </section>
        <section class="panel dash-status">
            <div class="spread"><h3>حالات العضوية</h3><span class="tag mint">{{$publishedRate}}% منشور</span></div>
            <div class="dash-stripe" aria-hidden="true">
                @foreach($parts as $state=>$n)
                    @if($n)<span class="tone-{{$state}}" style="flex:{{$n}}"></span>@endif
                @endforeach
            </div>
            @foreach($parts as $state=>$n)
            <div class="dash-line">
                <i class="tone-{{$state}}"></i>
                @if($u->super)<a href="/admin/members?state={{$state}}">{{$labels[$state]}}</a>@else<span>{{$labels[$state]}}</span>@endif
                <b>{{number_format($n)}}</b>
            </div>
            @endforeach
        </section>
    </div>
    @if($counts)
    <section class="panel dash-tasks">
        <h3>{{mtcIcon('list-filter')}} محتاج متابعة</h3>
        <div class="data-frame"><table class="data-grid"><thead><tr><th>القسم</th><th>بانتظار المراجعة</th><th>الإجراء</th></tr></thead>
<tbody>@foreach($counts as $key=>$n)
<tr><td>{{$nav[$key][0]}}</td><td><span class="tag {{$n?'pending-note':'gray'}}">{{$n}}</span></td>
<td><a href="/admin/{{$key}}{{['members'=>'?state=pending','companies'=>'?pending=1','opps'=>($u->allowed('opps')||$u->allowed('publishOpp'))?'?state=review':''][$key]??''}}">فتح القائمة {{mtcIcon('arrow-left')}}</a></td></tr>
@endforeach</tbody></table></div>
</section>
    @endif
    <div class="dash-groups">
    @foreach($groups as [$icon,$title,$items])
        <section class="panel"><h3>{{mtcIcon($icon)}} {{$title}}</h3>
        @foreach($items as $label=>$n)
            <div class="dash-line"><span>{{$label}}</span><b>{{number_format($n)}}</b></div>
        @endforeach
        </section>
    @endforeach
    </div>
    <div class="panel dash-bottom">
        <div>{{mtcIcon('eye')}} إجمالي مشاهدات البروفايلات <b>{{number_format($stats['views'])}}</b></div>
        <div>{{mtcIcon('bell')}} حسابات مشتركة في إشعارات Push <b>{{number_format($stats['push'])}}</b></div>
    </div>
</div>
