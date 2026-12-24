@extends('admin.shell')
@section('title','مراجعة عضو')
@section('content')
<div class="narrow stack"><a href="{{isset($nav['members'])?'/admin/members':'/admin/reports'}}">رجوع للقائمة</a>
<div class="panel stack"><div class="spread"><h1>{{$person->name}}</h1><span class="tag">{{stateLabel($person->state)}}</span></div>
<p><bdi>{{$person->p('role')}}</bdi> @if($person->p('city')) · {{$person->p('city')}} @endif · <bdi dir="ltr">#{{$person->id}}</bdi></p>
@include('admin.last-visit')
@if($me->allowed('review')&&$person->state==='pending')@include('partials.avatar') @if($person->p('cover'))<img class="eventcover" src="/files/{{$person->id}}/cover?v={{imageVersion($person->p('cover'))}}" alt="">@endif @endif
<p class="copy">{{$person->p('bio')}}</p>
@foreach(config('mtc.categories') as $k=>$label)
@if($person->p($k,[]))<div class="chips"><b>{{$label}}</b>@foreach($person->p($k,[]) as $id)<span class="tag">{{$terms[$id]??''}}</span>@endforeach</div>@endif
@endforeach
@foreach($items as $i)<div class="box"><b>{{$i->side==='offer'?'أقدر أقدم':'بدور على'}} · {{config('mtc.kind_labels')[$i->kind]??$i->kind}} {{payName($i->payment)}}</b><p class="copy">{{$i->description}}</p></div>@endforeach
@if($me->sees($person))<a href="/people/{{$person->id}}">فتح البروفايل</a>@endif
@if($person->review_note)<p>{{$person->review_note}}</p>@endif</div>
@if(!$person->super&&!$person->is($me)&&($me->super||!$person->permissions))
@if(($person->state==='pending'&&($me->allowed('accept')||$me->allowed('reject')))||(in_array($person->state,['active','suspended'])&&$me->allowed('suspend')))
<form method="post" class="panel stack">@csrf<label>رسالة للعضو مطلوبة عند الرفض أو طلب استكمال أو الإيقاف<textarea name="note" maxlength="500">{{old('note')}}</textarea></label><div class="row">
@if($person->state==='pending')
<input type="hidden" name="revision" value="{{\App\Http\Controllers\ProfileController::pendingRevision($person)}}">
@if($me->allowed('accept'))<button name="action" value="active">قبول العضوية</button>@endif
@if($me->allowed('reject'))<button name="action" value="revise" class="outline">طلب استكمال</button><button class="danger" name="action" value="rejected">رفض</button>@endif
@elseif($person->state==='active')<button name="action" class="danger" value="suspended" data-confirm="الإيقاف هينهي الاتصالات ويلغي تسجيلات الحضور. متأكد؟">إيقاف العضو</button>
@else<button name="action" value="restore">إعادة التفعيل</button>@endif
</div></form>@endif @endif
@if($me->allowed('award')&&$person->state==='active')
<section class="panel stack"><h2>شارات العضو</h2>
@php($has=$person->badges()->pluck('id'))
<div class="data-frame"><table class="data-grid"><thead><tr><th>الشارة</th><th>الإجراء</th></tr></thead><tbody>
@forelse(DB::table('badges')->get() as $badge)
<tr><td>@include('partials.badge')</td><td><form action="/admin/award/{{$person->id}}" method="post" class="spread">@csrf<input name="badge_id" type="hidden" value="{{$badge->id}}">
@if($has->contains($badge->id))<button name="action" class="outline" value="remove">سحب الشارة</button>@else<button name="action" value="give">منح الشارة</button>@endif</form></td></tr>
@empty<tr><td colspan="2">لسه مفيش شارات مضافة.</td></tr>@endforelse</tbody></table></div></section>@endif
</div>
@endsection
