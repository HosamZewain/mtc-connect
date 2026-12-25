@php
    use App\Support\MemberProfile;
@endphp
@foreach(['opportunities'=>$opportunities,'companies'=>$companies] as $type=>$entries)
@php
    $total = $publicView ? $entries->count() : $entries->total();
    $isOpportunity = $type === 'opportunities';
    $title = $isOpportunity ? ($own ? 'فرص نشرتها' : 'الفرص المنشورة') : ($own ? 'شركات أضفتها' : 'الشركات المضافة');
@endphp
@continue(!$total)
<section class="panel stack member-posts" id="member-{{$type}}">
    <div class="spread">
        <h2><span class="section-icon">{{mtcIcon($isOpportunity?'briefcase-business':'building-2')}}</span>{{$title}} <span class="tag">{{MemberProfile::number($total)}}</span></h2>
        @if($own)<a href="/{{$type}}?mine=1" class="textlink">{{$isOpportunity?'إدارة الفرص':'إدارة الشركات'}}</a>@endif
    </div>
    <div class="member-columns">
        @foreach($entries as $entry)
        @php
            $info = $publicView ? $entry : ($isOpportunity ? json_decode($entry->published,true) : $entry->published);
            $date = $isOpportunity ? ($publicView ? $info['published_at'] : $entry->published_at) : null;
        @endphp
        @if($publicView)
        <article class="resource">
        @else
        <a class="resource" href="/{{$type}}/{{$entry->id}}">
        @endif
        @if($isOpportunity)
            @if($publicView)<span class="company-mark">{{mtcIcon('briefcase-business')}}</span>@endif
            <span>
                <strong><bdi>{{$info['title']}}</bdi></strong>
                <small>
                    <bdi>{{config('mtc.kind_labels')[$info['kind']]??$info['kind']}}</bdi>
                    <bdi>{{payName($info['payment'])}}</bdi>
                    @if($date)<time datetime="{{substr($date,0,10)}}">{{memberDate($date)}}</time>@endif
                </small>
            </span>
        @else
            @if($publicView && !empty($info['logoUrl']))<img src="{{$info['logoUrl']}}" alt="" loading="lazy" width="48" height="48">
            @elseif(!$publicView && !empty($info['logo']))<img src="{{$entry->mediaUrl('published','logo')}}" alt="" loading="lazy">
            @else<span class="company-mark">{{mtcIcon('building-2')}}</span>@endif
            <span>
                <strong><bdi>{{$info['name']}}</bdi></strong>
                <small>
                    @if(!empty($info['city']))<bdi>{{$info['city']}}</bdi>@endif
                    @foreach(array_slice($info['specialties']??[],0,2) as $specialty)<bdi>{{$specialty}}</bdi>@endforeach
                </small>
            </span>
        @endif
        @if($publicView)
        </article>
        @else
            {{mtcIcon('arrow-left')}}
        </a>
        @endif
        @endforeach
    </div>
    @if(!$publicView && $entries->hasPages())
    <nav class="row" aria-label="{{$title}}">
        @if($entries->previousPageUrl())<a class="btn soft" href="{{$entries->previousPageUrl()}}">السابق</a>@endif
        <span>{{MemberProfile::number($entries->currentPage())}} من {{MemberProfile::number($entries->lastPage())}}</span>
        @if($entries->nextPageUrl())<a class="btn soft" href="{{$entries->nextPageUrl()}}">التالي</a>@endif
    </nav>
    @endif
</section>
@endforeach
