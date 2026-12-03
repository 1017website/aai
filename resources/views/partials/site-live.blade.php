<details class="live-dock" data-live-key="{{ $broadcast['id'] }}" @if ($forceOpen ?? false) open data-live-preview @endif>
    <summary class="live-dock-heading">
        <span class="live-dock-brand">
            @if ($broadcast['is_live'])<span aria-hidden="true" class="live-dock-dot"></span>Siaran langsung
            @else Video AAI
            @endif
        </span>
        <span class="live-dock-toggle" aria-hidden="true">
            <span class="live-dock-collapse">Minimize</span>
            <span class="live-dock-expand">Buka</span>
        </span>
    </summary>
    <div class="live-dock-content">
        @if ($broadcast['title'] !== '')<h2>{{ $broadcast['title'] }}</h2>@endif
        @php($playerTitle = $broadcast['title'] !== '' ? $broadcast['title'] : ($broadcast['is_live'] ? 'Siaran langsung AAI' : 'Video AAI'))
        @if ($broadcast['media_url'])
            <video class="live-dock-player" data-video-src="{{ $broadcast['media_url'] }}"
                aria-label="{{ $playerTitle }}" controls playsinline preload="metadata"
                @if ($broadcast['autoplay']) autoplay muted @endif></video>
        @else
            <iframe class="live-dock-player"
                src="{{ $broadcast['embed'] }}"
                title="{{ $playerTitle }}"
                loading="lazy"
                referrerpolicy="strict-origin-when-cross-origin"
                allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                allowfullscreen></iframe>
        @endif
        @if ($broadcast['description'])<p class="preserve-lines">{{ $broadcast['description'] }}</p>@endif
    </div>
</details>
