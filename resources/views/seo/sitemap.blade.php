{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach ($pages as $page)
        <url><loc>{{ $seo->url($page) }}</loc></url>
    @endforeach
    @foreach ($articles as $article)
        <url>
            <loc>{{ $seo->url('baca', ['slug' => $article->slug]) }}</loc>
            @if ($article->updated_at)<lastmod>{{ $article->updated_at->toAtomString() }}</lastmod>@endif
        </url>
    @endforeach
</urlset>
