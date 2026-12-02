<dialog class="announcement" id="site-announcement" aria-labelledby="site-announcement-title" data-announcement-key="{{ $announcement['key'] }}" @if ($forceOpen ?? false) data-announcement-preview @endif>
    <header class="announcement-header">
        <h2 id="site-announcement-title">{{ $announcement['heading'] }}</h2>
        <form method="dialog"><button class="announcement-close" type="submit" autofocus aria-label="Tutup popup">Tutup</button></form>
    </header>
    <section class="announcement-content">
        <img class="announcement-image" loading="lazy" src="{{ asset('aai/assets/'.$announcement['news']['image'].'.webp') }}" alt="{{ $announcement['news']['alt'] }}" width="600" height="230">
        <h3>{{ $announcement['news']['title'] }}</h3>
        <p>{{ $announcement['news']['summary'] }}</p>
        <a class="btn btn-dark small" href="{{ route('baca', $announcement['news']['slug']) }}">Baca berita</a>
    </section>
</dialog>
