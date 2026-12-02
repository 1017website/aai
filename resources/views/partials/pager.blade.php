@if ($items->hasPages())
    <nav class="actions" aria-label="Navigasi halaman">
        @if ($items->previousPageUrl())<a class="btn btn-line small" href="{{ $items->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())<a class="btn btn-line small" href="{{ $items->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
@endif
