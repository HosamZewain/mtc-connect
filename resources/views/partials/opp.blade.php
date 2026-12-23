@php($info=json_decode($row->published??$row->pending,true))
<article class="panel stack opportunity-card">
<div class="chips"><span class="tag">{{config('mtc.kind_labels')[$info['kind']]??$info['kind']}}</span><span class="tag mint">{{payName($info['payment'])}}</span>
@if($row->user_id===$me->id)<span class="tag gray">{{stateLabel($row->state)}}</span>@if($row->pending&&$row->published&&$row->state!=='closed')<small>{{$row->note?'التعديل محتاج مراجعتك':'تعديل قيد المراجعة'}}</small>@endif @endif</div>
@if(isset($row->sent_at))<small class="ready">أرسلت اهتمامك · {{startsOn($row->sent_at)}}</small>@endif
<a href="/opportunities/{{$row->id}}"><h2>{{$info['title']}}</h2></a>
@include('partials.opp-author')
<p>{{Str::limit($info['description'],145)}}</p><div class="spread"><span>{{$info['place']??''}}</span><a class="textlink" href="/opportunities/{{$row->id}}">تفاصيل الفرصة {{mtcIcon('arrow-left')}}</a></div></article>
