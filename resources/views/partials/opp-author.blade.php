<div class="opp-author">
<a @if($me->state==='active')href="/people/{{$row->user_id}}"@endif>@isset($author)@include('partials.avatar',['person'=>$author])@else{{mtcIcon('circle-user-round')}}@endisset <bdi>{{$author->name??$row->author_name}}</bdi></a>
@if($row->published_at)
<time datetime="{{substr($row->published_at,0,10)}}">{{mtcIcon('calendar-days')}} نُشرت {{memberDate($row->published_at)}}</time>
@else
<small>لم تُنشر بعد</small>
@endif
</div>
