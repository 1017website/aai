@extends('layouts.site')
@section('title', $article['title'].' | AAI Officium Nobile')
@section('description', $article['summary'])
@section('content')
@include('partials.heading', ['title' => $article['title'], 'description' => $article['summary'], 'category' => $article['category']])
<section class="content-section shell split">
    <article class="prose">
        <img @class(['major-image', 'publication-documentation' => $article['gallery'] !== [], 'publication-poster' => $article['image'] === 'babinkum-ham-tni-51']) src="{{ asset('aai/assets/'.$article['image'].'.webp') }}" alt="{{ $article['alt'] }}">
        @foreach ($article['sections'] as [$heading, $body])
            @if ($heading !== '')<h2>{{ $heading }}</h2>@endif
            <p class="preserve-lines">{{ $body }}</p>
        @endforeach
        @if ($article['gallery'])
            <h2>Dokumentasi</h2>
            <div class="publication-gallery">
                @foreach ($article['gallery'] as $photo)
                    <figure>
                        <img loading="lazy" src="{{ asset('aai/assets/'.$photo['image'].'.webp') }}" alt="{{ $photo['alt'] }}">
                        <figcaption>{{ $photo['caption'] }}</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
        <hr class="section-divider">
        <a class="btn btn-line" href="{{ route('publikasi') }}">Semua publikasi</a>
    </article>
    @include('partials.sidebar')
</section>
@endsection
