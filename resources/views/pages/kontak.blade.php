@extends('layouts.site')
@php
    $copy = app(\App\Services\SiteContent::class)->page('kontak');
    $primaryAddress = implode("\n", [$copy['isi_halaman_2'], $copy['isi_halaman_3'], $copy['isi_halaman_4']]);
@endphp

@section('title', $copy['browser_title'])
@section('description', $copy['meta_description'])
@section('content')
<section class="page-heading">
    <div class="shell">
        <nav aria-label="Jejak halaman" class="crumb">
            <a href="{{ route('beranda') }}">Beranda</a>
            <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            <span>{{ $copy['pembuka_halaman_1'] }}</span>
        </nav>
        <h1>{{ $copy['pembuka_halaman_2'] }}</h1>
        <p>{{ $copy['pembuka_halaman_3'] }}</p>
    </div>
</section>
<section class="content-section shell split">
    <article class="prose">
        <h2>{{ $copy['isi_halaman_1'] }}</h2>
        <div class="contact-card">
            @foreach ([$primaryAddress, ...$copy['additional_addresses']] as $address)
                <div class="contact-address">
                    <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.6"/></svg>
                    <span class="preserve-lines">{{ $address }}</span>
                </div>
            @endforeach
            <a href="tel:{{ $copy['phone_number'] }}">
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 3 3-.5 2 5-2.3 1.7c1.1 2.6 3.3 4.8 6 6l1.5-2.2 5 2-.5 3.2c-.2 1.4-1.5 2.4-3 2.2C9.4 19.5 4.5 14.6 2.9 6c-.3-1.5.8-2.8 3.1-3Z"/></svg>
                {{ $copy['phone_label'] }}
            </a>
            <a href="mailto:{{ $copy['email'] }}">
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                {{ $copy['email'] }}
            </a>
        </div>
        <div class="actions" style="margin-top:22px">
            <a class="btn btn-dark" href="mailto:{{ $copy['email'] }}">{{ $copy['isi_halaman_5'] }}</a>
            <a class="btn btn-line" href="{{ $copy['isi_halaman_6'] }}" target="_blank" rel="noopener">{{ $copy['isi_halaman_7'] }}</a>
        </div>
    </article>
    @include('partials.sidebar')
</section>
@endsection
