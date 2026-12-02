<details class="live-dock" open data-live-key="{{ $broadcast['id'] }}" @if ($forceOpen ?? false) data-live-preview @endif>
    <summary class="live-dock-heading">
        <span class="live-dock-brand"><span aria-hidden="true" class="live-dock-dot"></span>YouTube Live</span>
        <span class="live-dock-toggle" aria-hidden="true">
            <span class="live-dock-collapse">Ciutkan</span>
            <span class="live-dock-expand">Buka</span>
        </span>
    </summary>
    <div class="live-dock-content">
        <h2>{{ $broadcast['title'] }}</h2>
        <iframe class="live-dock-player"
            src="{{ $broadcast['embed'] }}"
            title="{{ $broadcast['title'] }}"
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin"
            allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
            allowfullscreen></iframe>
        @if ($broadcast['description'])<p class="preserve-lines">{{ $broadcast['description'] }}</p>@endif
        <a class="textlink" href="{{ $broadcast['watch'] }}" target="_blank" rel="noopener">Buka di YouTube <span aria-hidden="true">↗</span></a>
    </div>
</details>
