<a class="story" href="{{ route('baca', $article['slug']) }}">
    <div class="story-media"><img loading="lazy" src="{{ asset('aai/assets/'.$article['image'].'.webp') }}" alt="{{ $article['alt'] }}"></div>
    <span class="story-category">{{ $article['category'] }}</span>
    <h3>{{ $article['title'] }}</h3>
    <p>{{ $article['summary'] }}</p>
    <span class="story-read">Baca selengkapnya</span>
</a>
