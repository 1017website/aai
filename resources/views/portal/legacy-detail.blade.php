@extends('layouts.staff')
@section('title', 'Detail anggota | AAI Officium Nobile')
@section('content')
@include('partials.staff-heading', ['title' => $name,
    'actionUrl' => $account?->hasIssuedCard() ? route('staff.members.card', ['member' => $account, 'dari' => 'arsip']) : null,
    'actionLabel' => 'Lihat dan cetak kartu'])
<section class="legacy-detail">
    <div class="actions legacy-back">
        <a class="btn btn-line small" href="{{ route('staff.members', $filters) }}">Kembali ke daftar anggota</a>
        <a class="btn btn-line small" href="{{ route('staff.members.legacy.pdf', $record->ID) }}">Unduh PDF</a>
        @if ($account)
            <a class="btn btn-dark small" href="{{ route('staff.show', ['member' => $account, 'dari' => 'anggota'] + $filters) }}">Lihat akun portal</a>
        @endif
    </div>
    @include('partials.feedback')
    <div class="legacy-detail-grid">
        <aside class="stack">
            <section class="panel">
                <h2>Foto profil</h2>
                @if ($hasPhoto)
                    <a href="{{ route('staff.members.legacy.photo', $record->ID) }}" aria-label="Buka foto profil ukuran asli" class="legacy-portrait-link">
                        <img class="legacy-portrait" src="{{ route('staff.members.legacy.photo', $record->ID) }}" alt="Foto profil {{ $name }}" width="256" height="256">
                    </a>
                @else
                    <p>Foto profil tidak tersedia dalam arsip ini.</p>
                @endif
            </section>
            <section class="panel">
                <h2>Berkas anggota</h2>
                @if ($documents)
                    <ul class="legacy-documents">
                        @foreach ($documents as $kind => $document)
                            <li>
                                @if ($document['available'])
                                    <a class="textlink" href="{{ route('staff.members.legacy.document', ['legacyId' => $record->ID, 'kind' => $kind] + $filters) }}" data-document-preview>{{ $document['label'] }}</a>
                                @else
                                    <span>{{ $document['label'] }}<small>File tidak tersedia</small></span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p>Tidak ada berkas tercatat.</p>
                @endif
            </section>
        </aside>
        <div class="stack legacy-fields">
            @if ($canUpdateActivationEmail)
                <section class="panel stack">
                    <h2>Email aktivasi</h2>
                    <p class="intro">Cocokkan identitas dan NIA, lalu isi alamat email yang bisa diakses oleh anggota.</p>
                    <form class="stack" method="post" action="{{ route('staff.members.legacy.email', ['legacyId' => $record->ID] + $filters) }}">
                        @csrf
                        @method('PUT')
                        <label class="field">Email anggota<input name="email" type="email" maxlength="100" value="{{ old('email', trim((string) $record->user_email)) }}" required></label>
                        <div class="actions"><button type="submit" class="btn btn-dark">Simpan email aktivasi</button></div>
                    </form>
                    @if ($activationEmail)
                        <form class="stack" method="post" action="{{ route('staff.members.legacy.activation', ['legacyId' => $record->ID] + $filters) }}">
                            @csrf
                            <input type="hidden" name="activation_email" value="{{ $activationEmail }}">
                            <p class="intro">Tautan dikirim ke email tersimpan <strong>{{ $activationEmail }}</strong>.</p>
                            <div class="actions"><button type="submit" class="btn btn-dark">Kirim tautan aktivasi</button></div>
                        </form>
                    @endif
                </section>
            @endif
            @if ($canRenew)
                @include('partials.staff-renewal', [
                    'renewalUrl' => route('staff.members.legacy.renew', ['legacyId' => $record->ID] + $filters),
                ])
            @endif
            @foreach ($sections as $title => $fields)
                <section class="panel">
                    <h2>{{ $title }}</h2>
                    @if ($fields)
                        <dl class="legacy-data">
                            @foreach ($fields as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                    @else
                        <p>Belum tercatat di arsip.</p>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</section>
@endsection
