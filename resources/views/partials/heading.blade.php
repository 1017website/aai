<section class="page-heading">
    <div class="shell">
        <nav class="crumb" aria-label="Jejak halaman">
            <a href="{{ route('beranda') }}">Beranda</a>
            <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            <span>{{ $category ?? $title }}</span>
        </nav>
        <h1>{{ $title }}</h1>
        @isset($description)<p>{{ $description }}</p>@endisset
    </div>
</section>
