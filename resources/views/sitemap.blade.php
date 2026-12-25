<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{url('/')}}</loc></url>
@if(config('mtc.registration'))<url><loc>{{url('/register')}}</loc></url>@endif
<url><loc>{{url('/events')}}</loc></url>
@foreach($eventIds as $eventId)<url><loc>{{url('/events/'.$eventId)}}</loc></url>@endforeach
@foreach($slugs as $slug)<url><loc>{{url('/u/'.$slug)}}</loc></url>@endforeach
</urlset>
