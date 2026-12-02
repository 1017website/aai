@extends('layouts.site')
@php
    $siteContent = app(\App\Services\SiteContent::class);
    $copy = $siteContent->page('privasi');
@endphp

@section('title', $copy['browser_title'])
@section('description', $copy['meta_description'])
@section('content')
@include('partials.heading', ['title' => $copy['pembuka_halaman_1'], 'description' => $copy['pembuka_halaman_2']])
<section class="content-section shell split">
    <article class="prose">
        <h2>{{ $copy['isi_halaman_1'] }}</h2>
        <p>{{ $copy['isi_halaman_2'] }}</p>
        <h2>{{ $copy['isi_halaman_3'] }}</h2>
        <p>{{ $copy['isi_halaman_4'] }}</p>
        <h2>{{ $copy['isi_halaman_5'] }}</h2>
        <p>{{ $copy['isi_halaman_6'] }}</p>
        <p><a href="{{ route('kontak') }}">{{ $copy['isi_halaman_7'] }}</a> untuk pertanyaan atau koreksi data.</p>
    </article>
    @include('partials.sidebar')
</section>
@endsection
