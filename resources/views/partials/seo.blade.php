@php
    $title = \Illuminate\Support\Str::squish(html_entity_decode($__env->yieldContent('title', e(config('aai_site.title'))), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $description = \Illuminate\Support\Str::squish(html_entity_decode($__env->yieldContent('description', e(config('aai_site.description'))), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $seo = app(\App\Services\SiteSeo::class);
    $routeName = request()->route()?->getName();
    $isArticle = $routeName === 'baca' && isset($article['slug']);
    $canonical = match (true) {
        $isArticle => $seo->url('baca', ['slug' => $article['slug']]),
        isset($activePage) && in_array($routeName, \App\Services\SiteSeo::PAGES, true) => $seo->url($routeName),
        default => null,
    };
@endphp
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if (! $canonical || ! config('aai_site.indexable'))
    <meta name="robots" content="noindex, follow">
@endif
@if ($canonical)
    @php
        $siteContent = app(\App\Services\SiteContent::class);
        if ($isArticle) {
            $image = $seo->mediaUrl($article['image_url']);
            $alt = $article['alt'];
        } else {
            $homepage = $siteContent->page('beranda');
            $image = $seo->mediaUrl($siteContent->image($homepage['bagian_utama_1']));
            $alt = $homepage['bagian_utama_2'];
        }
    @endphp
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="{{ $isArticle ? 'article' : 'website' }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $sharedCopy['brand_name'] }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $image }}">
    @if ($alt !== '')<meta property="og:image:alt" content="{{ $alt }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    @if ($isArticle || $routeName === 'beranda')
        @php
            $homeUrl = $seo->url('beranda');
            $publisher = [
                '@type' => 'Organization',
                '@id' => $homeUrl.'#organisasi',
                'name' => $sharedCopy['brand_name'],
                'url' => $homeUrl,
                'logo' => $seo->mediaUrl($siteContent->image($sharedCopy['logo'])),
                'sameAs' => [$sharedCopy['instagram_url'], $sharedCopy['youtube_url']],
            ];
            $structuredData = $isArticle ? [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'mainEntityOfPage' => $canonical,
                'headline' => $article['title'],
                'description' => $description,
                'image' => $image,
                'publisher' => $publisher,
            ] : [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebSite',
                        'url' => $homeUrl,
                        'name' => $sharedCopy['brand_short'].' '.$sharedCopy['brand_line'],
                        'alternateName' => $sharedCopy['brand_name'],
                        'publisher' => ['@id' => $publisher['@id']],
                    ],
                    $publisher,
                ],
            ];
        @endphp
        <script type="application/ld+json">@json($structuredData)</script>
    @endif
@endif
