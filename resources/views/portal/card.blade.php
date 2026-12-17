@extends($staff ? 'layouts.staff' : 'layouts.site')
@section('title', 'Kartu anggota | AAI')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('aai/card.css') }}?v={{ filemtime(public_path('aai/card.css')) }}">
    <script defer src="{{ asset('aai/qr.js') }}"></script>
    <script defer src="{{ asset('aai/card.js') }}"></script>
@endpush
@section('content')
@if ($staff)
    @include('partials.staff-heading', ['title' => 'Kartu anggota'])
@else
    @include('partials.heading', ['title' => 'Kartu anggota'])
@endif
<section @class(['membership-card-page', 'content-section shell' => ! $staff])>
    <div class="membership-card-sheet" @if ($staff) data-printable-card @endif>
        <figure class="membership-card-side">
            <figcaption>Depan</figcaption>
            <div class="membership-card membership-card-front">
                <div class="membership-card-issuer">
                    <img src="{{ asset('aai/assets/aai-logo.svg') }}" alt="">
                    <div><strong>Asosiasi Advokat Indonesia</strong><span>Kartu anggota</span></div>
                </div>
                <div class="membership-card-front-body">
                    <div @class(['membership-card-holder', 'has-portrait' => $hasPhoto])>
                        @if ($hasPhoto)
                            <img class="membership-card-photo" src="{{ route('member.file', [$member, 'photo']) }}" alt="Foto anggota">
                        @endif
                        <div class="membership-card-details">
                            @php($nameLength = mb_strlen($member->user->name))
                            <h2 @class(['membership-card-name', 'long-name' => $nameLength > 60, 'extended-name' => $nameLength > 110])>{{ $member->user->name }}</h2>
                            <dl class="membership-card-identity">
                                <div><dt>NIA</dt><dd>{{ $member->nia }}</dd></div>
                                @if ($city)
                                    <div><dt>Kota/Kabupaten</dt><dd>{{ $city }}</dd></div>
                                @endif
                            </dl>
                        </div>
                    </div>
                    <div class="membership-card-qr" data-card-url="{{ route('verifikasi.token', $member->card_token) }}" role="img" aria-label="QR verifikasi kartu"></div>
                </div>
            </div>
        </figure>
        <figure class="membership-card-side">
            <figcaption>Belakang</figcaption>
            <div class="membership-card membership-card-back">
                <div class="membership-card-back-heading">Periode kartu</div>
                <div class="membership-card-period">
                    <p class="membership-card-validity">Masa berlaku kartu anggota {{ $cardExpiresOn->year - $cardStartsOn->year }} tahun sejak <time datetime="{{ $cardStartsOn->toDateString() }}">{{ $cardStartsOn->locale('id')->translatedFormat('j F Y') }}</time> sampai <time datetime="{{ $cardExpiresOn->toDateString() }}">{{ $cardExpiresOn->locale('id')->translatedFormat('j F Y') }}</time>.</p>
                    <p class="membership-card-instruction">Pindai QR di sisi depan untuk memeriksa status aktif anggota.</p>
                </div>
                <div class="membership-card-website">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'aai.id' }}</div>
            </div>
        </figure>
    </div>
    <div class="actions card-actions">
        @if ($staff)
            <button class="btn btn-dark" type="button" data-print-card>Cetak kedua sisi</button>
        @endif
        <a class="btn btn-line" href="{{ route('verifikasi.token', $member->card_token) }}">Buka verifikasi</a>
        <a class="textlink" href="{{ $backUrl }}">{{ $staff ? 'Kembali ke detail anggota' : 'Kembali ke keanggotaan saya' }}</a>
    </div>
    @unless ($member->directory_visible)
        <p class="intro">Nama anggota mengikuti pengaturan privasi portal.</p>
    @endunless
</section>
@endsection
