@extends('layouts.site')
@php
    $siteContent = app(\App\Services\SiteContent::class);
    $copy = $siteContent->page('bantuan');
@endphp


@section('title', $copy['browser_title'])
@section('description', $copy['meta_description'])
@section('content')
<section class="page-heading"><div class="shell"><nav aria-label="Jejak halaman" class="crumb"><a href="{{ route('beranda') }}">Beranda</a><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg><span>{{ $copy['pembuka_halaman_1'] }}</span></nav><h1>{{ $copy['pembuka_halaman_2'] }}</h1><p>{{ $copy['pembuka_halaman_3'] }}</p></div></section><section class="content-section shell split"><article class="prose"><h2>{{ $copy['isi_halaman_1'] }}</h2><div class="faq"><details><summary>{{ $copy['isi_halaman_2'] }}</summary><p>{{ $copy['isi_halaman_3'] }}</p></details><details><summary>{{ $copy['isi_halaman_4'] }}</summary><p>{{ $copy['isi_halaman_5'] }}</p></details><details><summary>{{ $copy['isi_halaman_6'] }}</summary><p>{{ $copy['isi_halaman_7'] }}</p></details><details><summary>{{ $copy['isi_halaman_8'] }}</summary><p>{{ $copy['isi_halaman_9'] }}</p></details><details><summary>{{ $copy['isi_halaman_10'] }}</summary><p>{{ $copy['isi_halaman_11'] }}</p></details></div><div class="actions" style="margin-top:22px"><a href="{{ route('kontak') }}" class="btn btn-line"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>{{ $copy['isi_halaman_12'] }}</a></div></article>@include('partials.sidebar')</section>

@endsection
