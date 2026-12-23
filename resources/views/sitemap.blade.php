<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{url('/')}}</loc></url>
@if(config('mtc.registration'))<url><loc>{{url('/register')}}</loc></url>@endif
@foreach($slugs as $slug)<url><loc>{{url('/u/'.$slug)}}</loc></url>@endforeach
</urlset>
