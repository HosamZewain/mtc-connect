<div data-recent-alerts="{{$unread}}">
@forelse($alerts as $alert)
<form action="/alerts/{{$alert->id}}/open" method="post">
    @csrf
    <button type="submit" @class(['alert-menu-item','unread'=>!$alert->seen])>
        <span class="alert-menu-title" dir="auto">{{$alert->title}}</span>
        @if($alert->body)<span class="alert-menu-body" dir="auto">{{Str::limit($alert->body,140)}}</span>@endif
        <span class="alert-menu-meta">
            @unless($alert->seen)<b>جديد</b>@endunless
            <time datetime="{{\Carbon\Carbon::parse($alert->created_at)->toIso8601String()}}">{{startsOn($alert->created_at)}}</time>
        </span>
    </button>
</form>
@empty
<p>{{mtcIcon('bell')}} لسه مفيش إشعارات.</p>
@endforelse
</div>
