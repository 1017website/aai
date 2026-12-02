@extends('layouts.site')
@section('title', 'Kartu anggota | AAI Officium Nobile')
@push('scripts')
    <script defer src="{{ asset('aai/qr.js') }}"></script>
    <script defer src="{{ asset('aai/card.js') }}"></script>
@endpush
@section('content')
@include('partials.heading', ['title' => 'Kartu anggota'])
<section class="content-section shell">
    <div class="membercard" id="member-card">
        <div>
            <div class="cardbrand"><img src="{{ asset('aai/assets/aai-logo.svg') }}" alt=""><span><b>AAI</b> OFFICIUM NOBILE</span></div>
            <p class="cardlabel">Kartu anggota</p>
            <h3>{{ $member->user->name }}</h3>
            <small>{{ $member->nia }} @if ($member->city) · {{ $member->city }} @endif</small>
            <small>Berlaku sampai {{ $member->expires_on?->format('d/m/Y') ?? 'tanggal belum tercatat' }}</small>
        </div>
        <div class="qrbox" data-card-url="{{ route('verifikasi.token', $member->card_token) }}" role="img" aria-label="QR verifikasi kartu"></div>
    </div>
    <div class="actions card-actions">
        <button class="btn btn-dark" type="button" data-print-card>Cetak kartu</button>
        <a class="btn btn-line" href="{{ route('verifikasi.token', $member->card_token) }}">Buka verifikasi</a>
    </div>
    @unless ($member->directory_visible)<p class="intro">Hasil verifikasi QR muncul setelah anggota mengizinkan verifikasi di pengaturan privasi portal.</p>@endunless
</section>
@endsection
