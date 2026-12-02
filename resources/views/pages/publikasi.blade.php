@extends('layouts.site')
@php
    $siteContent = app(\App\Services\SiteContent::class);
    $copy = $siteContent->page('publikasi');
@endphp

@section('title', $copy['browser_title'])
@section('description', $copy['meta_description'])
@section('content')
@include('partials.heading', ['title' => $copy['pembuka_halaman_1'], 'description' => $copy['pembuka_halaman_2']])
<section class="content-section shell">
    <nav class="filterbar" aria-label="Filter kategori">
        @foreach ($categories as $item)
            <a class="chip {{ $category === $item ? 'active' : '' }}"
                href="{{ $item === 'Semua' ? route('publikasi') : route('publikasi', ['kategori' => $item]) }}"
                @if ($category === $item) aria-current="page" @endif>{{ $item }}</a>
        @endforeach
    </nav>
    <div class="story-grid">
        @forelse ($articles as $article)
            @include('partials.story')
        @empty
            <p>{{ $copy['isi_halaman_1'] }}</p>
        @endforelse
    </div>
</section>
@endsection
