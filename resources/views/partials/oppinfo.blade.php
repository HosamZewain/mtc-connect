<div class="chips"><span class="tag">{{config('mtc.kind_labels')[$data['kind']]??$data['kind']}}</span><span class="tag mint">{{payName($data['payment'])}}</span></div>
<h2>{{$data['title']}}</h2><p class="copy">{{$data['description']}}</p>
@if(!empty($data['place']))<p>{{mtcIcon('map-pin')}} {{$data['place']}}</p>@endif
@if(!empty($data['skills']))<p>المهارات المطلوبة · {{$data['skills']}}</p>@endif
