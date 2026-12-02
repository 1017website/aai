<!doctype html>
<html lang="id">
<head>
    @php($sharedCopy = app(\App\Services\SiteContent::class)->page('tampilan-umum'))
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', config('aai_site.title'))</title>
    <meta name="description" content="@yield('description', config('aai_site.description'))">
    <meta name="theme-color" content="#102333">
    <link rel="icon" href="{{ app(\App\Services\SiteContent::class)->image($sharedCopy['logo']) }}">
    @if (($activePage ?? '') === 'beranda')
        <link rel="preload" href="{{ app(\App\Services\SiteContent::class)->image($copy['bagian_utama_1'] ?? 'hero.webp') }}" as="image" fetchpriority="high">
    @endif
    <link rel="preload" href="{{ asset('aai/assets/fonts/editorial.woff') }}" as="font" type="font/woff" crossorigin>
    <link rel="stylesheet" href="{{ asset('aai/style.css') }}">
    <link rel="stylesheet" href="{{ asset('aai/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('aai/laravel.css') }}">
    <script defer src="{{ asset('aai/site.js') }}"></script>
    @stack('scripts')
</head>
<body>
    <a class="skip" href="#isi">Langsung ke isi</a>
    @php($announcement = isset($activePage) ? app(\App\Services\SiteAnnouncement::class)->visible(home: $activePage === 'beranda') : null)
    <div id="header">@include('partials.header')</div>
    <main id="isi" tabindex="-1">@yield('content')</main>
    <div id="footer">@include('partials.footer')</div>
    @if (request()->routeIs('anggota')) @include('partials.document-dialog') @endif
    @if ($announcement)
        @if ($announcement['news']) @include('partials.site-announcement') @endif
        @if ($announcement['broadcast']) @include('partials.site-live', ['broadcast' => $announcement['broadcast']]) @endif
        <script defer src="{{ asset('aai/site-announcement.js') }}"></script>
    @endif
</body>
</html>
