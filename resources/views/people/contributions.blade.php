@php
    use App\Support\MemberProfile;
@endphp
@foreach(['opportunities'=>$opportunities,'companies'=>$companies] as $type=>$entries)
@continue(!$entries->total())
@php($isOpportunity=$type==='opportunities')
@php($title=$isOpportunity?($own?'فرص نشرتها':'الفرص المنشورة'):($own?'شركات أضفتها':'الشركات المضافة'))
<section class="panel stack member-posts" id="member-{{$type}}">
    <div class="spread">
        <h2><span class="section-icon">{{mtcIcon($isOpportunity?'briefcase-business':'building-2')}}</span>{{$title}} <span class="tag">{{MemberProfile::number($entries->total())}}</span></h2>
        @if($own)<a href="/{{$type}}?mine=1" class="textlink">{{$isOpportunity?'إدارة الفرص':'إدارة الشركات'}}</a>@endif
    </div>
    <div class="member-columns">
        @foreach($entries as $entry)
        @if($isOpportunity)
        @php($info=json_decode($entry->published,true))
        <a class="resource" href="/opportunities/{{$entry->id}}">
            <span>
                <strong><bdi>{{$info['title']}}</bdi></strong>
                <small>
                    <bdi>{{config('mtc.kind_labels')[$info['kind']]??$info['kind']}}</bdi>
                    <bdi>{{payName($info['payment'])}}</bdi>
                    @if($entry->published_at)<time datetime="{{substr($entry->published_at,0,10)}}">{{memberDate($entry->published_at)}}</time>@endif
                </small>
            </span>
            {{mtcIcon('arrow-left')}}
        </a>
        @else
        @php($info=$entry->published)
        <a class="resource" href="/companies/{{$entry->id}}">
            @if(!empty($info['logo']))<img src="{{$entry->mediaUrl('published','logo')}}" alt="" loading="lazy">
            @else<span class="company-mark">{{mtcIcon('building-2')}}</span>@endif
            <span>
                <strong><bdi>{{$info['name']}}</bdi></strong>
                <small>
                    @if(!empty($info['city']))<bdi>{{$info['city']}}</bdi>@endif
                    @foreach(array_slice($info['specialties'],0,2) as $specialty)<bdi>{{$specialty}}</bdi>@endforeach
                </small>
            </span>
            {{mtcIcon('arrow-left')}}
        </a>
        @endif
        @endforeach
    </div>
    @if($entries->hasPages())
    <nav class="row" aria-label="{{$title}}">
        @if($entries->previousPageUrl())<a class="btn soft" href="{{$entries->previousPageUrl()}}">السابق</a>@endif
        <span>{{MemberProfile::number($entries->currentPage())}} من {{MemberProfile::number($entries->lastPage())}}</span>
        @if($entries->nextPageUrl())<a class="btn soft" href="{{$entries->nextPageUrl()}}">التالي</a>@endif
    </nav>
    @endif
</section>
@endforeach
