@extends('layouts.site')
@php
    $siteContent = app(\App\Services\SiteContent::class);
    $copy = $siteContent->page('pendidikan');
@endphp

@section('title', $copy['browser_title'])
@section('description', $copy['meta_description'])
@section('content')
@include('partials.heading', ['title' => $copy['pembuka_halaman_1'], 'description' => $copy['pembuka_halaman_2']])
<section class="content-section shell split">
    <article class="prose">
        <img class="major-image" src="{{ $siteContent->image($copy['isi_halaman_1']) }}" alt="{{ $copy['isi_halaman_2'] }}">
        <h2>{{ $copy['isi_halaman_3'] }}</h2>
        <p>{{ $copy['isi_halaman_4'] }}</p>
        <h2>{{ $copy['isi_halaman_5'] }}</h2>
        @forelse ($programs as $program)
            <details class="panel archive-item">
                <summary><strong>{{ $program->ppa_title }}</strong><br>{{ $program->ppa_city }} · {{ $program->ppa_year }}</summary>
                <p>{{ $program->ppa_university }}<br>{{ preg_replace('/\s+\?\s+/u', ' – ', $program->ppa_time) }}</p>
                <p>{{ $program->ppa_description }}</p>
            </details>
        @empty
            <p>{{ $copy['isi_halaman_6'] }}</p>
        @endforelse
        <div class="actions"><a href="{{ route('kontak') }}" class="btn btn-line">{{ $copy['isi_halaman_7'] }}</a></div>
    </article>
    @include('partials.sidebar')
</section>
@endsection
