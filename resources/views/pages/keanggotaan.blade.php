@extends('layouts.site')
@php
    $siteContent = app(\App\Services\SiteContent::class);
    $copy = $siteContent->page('keanggotaan');
@endphp


@section('title', $copy['browser_title'])
@section('description', $copy['meta_description'])
@section('content')
<section class="page-heading"><div class="shell"><nav aria-label="Jejak halaman" class="crumb"><a href="{{ route('beranda') }}">Beranda</a><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg><span>{{ $copy['pembuka_halaman_1'] }}</span></nav><h1>{{ $copy['pembuka_halaman_2'] }}</h1><p>{{ $copy['pembuka_halaman_3'] }}</p></div></section><section class="content-section shell split"><article class="prose"><h2>{{ $copy['isi_halaman_1'] }}</h2><p>{{ $copy['isi_halaman_2'] }}</p><h2>{{ $copy['isi_halaman_3'] }}</h2><ul><li>{{ $copy['isi_halaman_4'] }}</li><li>{{ $copy['isi_halaman_5'] }}</li><li>{{ $copy['isi_halaman_6'] }}</li></ul><h2>{{ $copy['isi_halaman_7'] }}</h2><p>{{ $copy['isi_halaman_8'] }}</p><div class="actions" style="margin-top:22px"><a href="{{ route('daftar') }}" class="btn btn-dark"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M3 20v-2a6 6 0 0 1 10-4.5M18 13v7m-3.5-3.5h7"/></svg>{{ $copy['isi_halaman_9'] }}</a><a href="{{ route('portal') }}" class="btn btn-line">{{ $copy['isi_halaman_10'] }}</a></div></article>@include('partials.sidebar')</section>

@endsection
