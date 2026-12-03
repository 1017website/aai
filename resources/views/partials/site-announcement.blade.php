<dialog class="announcement" id="site-announcement" aria-labelledby="site-announcement-title" data-announcement-key="{{ $announcement['key'] }}" @if ($forceOpen ?? false) data-announcement-preview @endif>
    <header class="announcement-header">
        <h2 id="site-announcement-title">{{ $announcement['heading'] }}</h2>
        <form method="dialog"><button class="announcement-close" type="submit" autofocus aria-label="Tutup popup">Tutup</button></form>
    </header>
    <div id="announcement-slides" @if (count($announcement['news']) > 1) class="announcement-slides" @endif>
        @foreach ($announcement['news'] as $article)
            <section class="announcement-content" data-announcement-slide @unless ($loop->first) hidden @endunless>
                <img class="announcement-image" loading="lazy" src="{{ asset('aai/assets/'.$article['image'].'.webp') }}" alt="{{ $article['alt'] }}" width="600" height="316">
                @if ($article['featured'])<span class="announcement-featured">Berita utama</span>@endif
                <h3 tabindex="-1">{{ $article['title'] }}</h3>
                <p>{{ $article['summary'] }}</p>
                <a class="btn btn-dark small" href="{{ route('baca', $article['slug']) }}">Baca berita</a>
            </section>
        @endforeach
    </div>
    @if (count($announcement['news']) > 1)
        <nav class="announcement-pagination" aria-label="Navigasi berita">
            <button class="announcement-close" type="button" data-announcement-step="-1" aria-controls="announcement-slides">Sebelumnya</button>
            <span data-announcement-count>1 dari {{ count($announcement['news']) }}</span>
            <button class="announcement-close" type="button" data-announcement-step="1" aria-controls="announcement-slides">Berikutnya</button>
            <span class="legacy-sr-only" data-announcement-status role="status"></span>
        </nav>
    @endif
</dialog>
