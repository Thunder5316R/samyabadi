{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{ route('home') }}</loc><changefreq>always</changefreq></url>
@foreach ($sections as $c)<url><loc>{{ route('section', $c) }}</loc><changefreq>hourly</changefreq></url>
@endforeach
@foreach ($posts as $p)<url><loc>{{ $p->url() }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
