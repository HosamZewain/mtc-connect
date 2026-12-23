@if($rows->hasPages())
<nav class="pager" aria-label="صفحات النتائج">
<small>عرض {{$rows->firstItem()??0}} – {{$rows->lastItem()??0}} من {{$rows->total()}}</small>
<div class="row">
@if($rows->previousPageUrl())<a href="{{$rows->previousPageUrl()}}" aria-label="الصفحة السابقة">{{mtcIcon('arrow-right')}}</a>@endif
@php($previous=0)
@foreach(collect([1,...range(max(1,min($rows->lastPage(),$rows->currentPage())-1),min($rows->lastPage(),$rows->currentPage()+1)),$rows->lastPage()])->unique()->sort() as $num)
@if($num>$rows->lastPage()) @continue @endif
@if($num>$previous+1)<span>…</span>@endif
<a href="{{$rows->url($num)}}" @if($num===$rows->currentPage()) aria-current="page" @endif>{{$num}}</a>
@php($previous=$num)
@endforeach
@if($rows->nextPageUrl())<a href="{{$rows->nextPageUrl()}}" aria-label="الصفحة التالية">{{mtcIcon('arrow-left')}}</a>@endif
</div></nav>
@endif
