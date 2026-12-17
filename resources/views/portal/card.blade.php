@extends($staff ? 'layouts.staff' : 'layouts.site')
@section('title', 'Kartu anggota | AAI Officium Nobile')
@push('scripts')
    <script defer src="{{ asset('aai/qr.js') }}"></script>
    <script defer src="{{ asset('aai/card.js') }}"></script>
@endpush
@section('content')
@if ($staff)
    @include('partials.staff-heading', ['title' => 'Kartu anggota'])
@else
    @include('partials.heading', ['title' => 'Kartu anggota'])
@endif
<section @class(['content-section shell' => ! $staff])>
    <div class="membercard" id="member-card" @if ($staff) data-printable-card @endif>
        <div>
            <div class="cardbrand"><img src="{{ asset('aai/assets/aai-logo.svg') }}" alt=""><span><b>AAI</b> OFFICIUM NOBILE</span></div>
            <p class="cardlabel">Kartu anggota</p>
            <h3>{{ $member->user->name }}</h3>
            <small>{{ $member->nia }} @if ($member->city) · {{ $member->city }} @endif</small>
            @if ($member->starts_on && $member->expires_on)
                @php($years = $member->cardValidityYears())
                <small>Masa Berlaku Kartu Anggota{{ $years ? ' '.$years.' tahun' : '' }} sejak {{ $member->starts_on->locale('id')->translatedFormat('j F Y') }} sampai {{ $member->expires_on->locale('id')->translatedFormat('j F Y') }}</small>
            @else
                <small>Berlaku sampai {{ $member->expires_on?->format('d/m/Y') ?? 'tanggal belum tercatat' }}</small>
            @endif
        </div>
        <div class="qrbox" data-card-url="{{ route('verifikasi.token', $member->card_token) }}" role="img" aria-label="QR verifikasi kartu"></div>
    </div>
    <div class="actions card-actions">
        @if ($staff)
            <button class="btn btn-dark" type="button" data-print-card>Cetak kartu</button>
        @endif
        <a class="btn btn-line" href="{{ route('verifikasi.token', $member->card_token) }}">Buka verifikasi</a>
        <a class="textlink" href="{{ $backUrl }}">{{ $staff ? 'Kembali ke detail anggota' : 'Kembali ke keanggotaan saya' }}</a>
    </div>
    <p class="intro">Pindai QR untuk melihat status kartu.@unless ($member->directory_visible) Nama anggota mengikuti pengaturan privasi portal.@endunless</p>
</section>
@endsection
