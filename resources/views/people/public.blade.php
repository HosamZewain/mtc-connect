@extends('people.profile-page')
@php
    // Only use the fields selected for the public link, even for signed-in viewers.
    $publicView = true;
    $own = false;
    $publicUrl = $shareUrl;
    $displayName = $profile['name'] ?? 'عضو في DTC Connect';
    $coverUrl = $profile['cover'] ?? null;
    $role = $profile['role'] ?? null;
    $city = $profile['city'] ?? null;
    $years = $profile['years'] ?? null;
    $bio = $profile['bio'] ?? null;
    $time = $profile['time'] ?? null;
    $joined = $profile['joined'] ?? null;
    $joinedDate = null;
    $socials = collect($profile['links']);
    $badges = collect($profile['badges'] ?? []);
    $groups = collect($profile)->only(['offer','need'])->filter(fn($items) => $items->isNotEmpty());
    $titles = collect(\App\Support\PublicProfile::LABELS)->only(['skill','specialty','field','industry']);
    $expertise = collect(['skill','specialty','field','industry'])
        ->mapWithKeys(fn($key) => [$key => $profile[$key] ?? []])->filter();
    $registrations = $profile['registrations'] ?? collect();
    $works = $profile['works'] ?? collect();
    $companies = $profile['companies'] ?? collect();
    $hasCompanies = $companies->isNotEmpty();
    $hasMain = $expertise->isNotEmpty() || $bio || $registrations->isNotEmpty() || $works->isNotEmpty() || $hasCompanies;
    $hasSidebar = $groups->isNotEmpty() || $badges->isNotEmpty() || $time;
@endphp

@section('portrait')
@if(isset($profile['picture']))
    <img class="avatar" src="{{$profile['picture']}}" alt="صورة العضو">
@else
    <span class="avatar">{{isset($profile['name']) ? mb_substr($displayName,0,1) : 'DTC'}}</span>
@endif
<a class="btn soft" href="{{$me?'/':'/register'}}">{{mtcIcon($me?'house':'user-plus')}} {{$me?'الصفحة الرئيسية':'انضم للمجتمع'}}</a>
@endsection

@section('member-status')
<span class="tag mint">عضو في المجتمع</span>
@endsection

@section('profile-after')
<noscript><a href="{{$shareUrl}}">{{$shareUrl}}</a></noscript>
@endsection

@section('contributions')
@if($hasCompanies)
<section class="panel stack member-posts" id="member-companies">
    <h2><span class="section-icon">{{mtcIcon('building-2')}}</span>الشركات المضافة <span class="tag">{{\App\Support\MemberProfile::number($companies->count())}}</span></h2>
    <div class="member-columns">
    @foreach($companies as $company)
        <article class="resource">
            <span class="company-mark">{{mtcIcon('building-2')}}</span>
            <span><strong><bdi>{{$company['name']}}</bdi></strong>
                <small>@if(!empty($company['city']))<bdi>{{$company['city']}}</bdi>@endif
                @foreach(array_slice($company['specialties']??[],0,2) as $specialty)<bdi>{{$specialty}}</bdi>@endforeach</small>
            </span>
        </article>
    @endforeach
    </div>
</section>
@endif
@endsection
