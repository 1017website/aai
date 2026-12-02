@extends('layouts.site')
@section('title', 'Keanggotaan saya | AAI Officium Nobile')
@section('content')
<section class="portalbg">
    <div class="shell">
        <div class="portalheading"><div><div class="eyebrow">Portal anggota</div><h1>{{ $member->user->name }}</h1></div>@include('partials.logout')</div>
        @include('partials.feedback')
        <div class="portalcols">
            <div class="stack">
                <section class="panel">
                    <h2>Status keanggotaan</h2>
                    <div class="info-row"><span>Tahap saat ini</span><strong>{{ config('aai.stages.'.$member->stage) }}</strong></div>
                    <div class="info-row"><span>Cabang</span><strong>{{ $member->city ?: 'Belum tercatat' }}</strong></div>
                    @if ($member->note)<p class="inline-note preserve-lines">{{ $member->note }}</p>@endif
                    @if ($member->photo || ($member->legacy_id && $hasLegacyPhoto))
                        <img class="portal-photo" src="{{ route('member.file', [$member, 'photo']) }}" alt="Foto profil anggota" width="96" height="96">
                    @endif
                </section>
                @if ($member->editable())
                    <section class="panel">
                        <h2>Lengkapi profil</h2>
                        <p class="intro">Unggah identitas, ijazah, dan dokumen sumpah untuk pengajuan kartu.</p>
                        <form method="post" enctype="multipart/form-data" action="{{ route('member.profile') }}" class="stack">
                            @csrf
                            <div class="form-grid">
                                <label class="field">Kota atau kabupaten cabang<select name="city" required>@include('partials.city-options', ['selectedCity' => old('city', $member->city)])</select></label>
                                <label class="field">Tanggal sumpah advokat<input type="date" name="oath_on" max="{{ today()->toDateString() }}" value="{{ old('oath_on', $member->oath_on?->toDateString()) }}" required></label>
                                <label class="field">Tempat pengambilan sumpah<input name="oath_location" maxlength="150" value="{{ old('oath_location', $member->oath_location) }}" required></label>
                                <label class="field">Nama kantor (opsional)<input name="office" maxlength="200" value="{{ old('office', $member->office) }}"></label>
                                @unless ($member->legacy_id)
                                    <label class="field">Referensi anggota 1<input name="reference_one" maxlength="150" value="{{ old('reference_one', $member->reference_one) }}"></label>
                                    <label class="field">Referensi anggota 2<input name="reference_two" maxlength="150" value="{{ old('reference_two', $member->reference_two) }}"></label>
                                @endunless
                                <label class="field">Foto profil (opsional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                                @foreach (['identity' => 'Identitas', 'diploma' => 'Ijazah', 'oath_document' => 'Dokumen sumpah'] as $kind => $label)
                                    <div class="stack small-gap">
                                        <label class="field">{{ $label }}<input type="file" name="{{ $kind }}" accept="application/pdf,image/jpeg,image/png"></label>
                                        @if ($member->$kind)<a class="textlink" href="{{ route('member.file', [$member, $kind]) }}" data-document-preview>Lihat {{ strtolower($label) }}</a>@endif
                                    </div>
                                @endforeach
                            </div>
                            <div class="actions"><button type="submit" class="btn btn-line">Simpan profil</button></div>
                        </form>
                    </section>
                @endif
                @if ($member->stage === 'verified')
                    <section class="panel">
                        <h2>Kartu anggota</h2>
                        <div class="info-row"><span>NIA</span><strong>{{ $member->nia }}</strong></div>
                        <div class="info-row"><span>Masa berlaku</span><strong>{{ $member->expires_on?->format('d/m/Y') ?? 'Belum tercatat' }}</strong></div>
                        <div class="actions"><a href="{{ route('member.card', $member) }}" class="btn btn-dark">Lihat dan cetak kartu</a></div>
                    </section>
                @endif
            </div>
            <div class="stack">
                <section class="panel">
                    <h2>Iuran anggota</h2>
                    @forelse ($payments as $payment)
                        <div class="info-row"><a class="textlink" href="{{ route('payment.proof', $payment) }}" data-document-preview>Lihat bukti · {{ $payment->created_at->format('d/m/Y') }}</a><strong>{{ config('aai.payments.'.$payment->status) }}</strong></div>
                        @if ($payment->note)<p class="inline-note preserve-lines">{{ $payment->note }}</p>@endif
                    @empty
                        <p class="intro">Belum ada bukti iuran di portal ini.</p>
                    @endforelse
                    @if (($member->editable() || in_array($member->stage, ['review', 'verified'], true))
                        && $payments->first()?->status !== 'pending'
                        && ($member->stage === 'verified' || $payments->first()?->status !== 'paid'))
                        <p class="intro preserve-lines">{{ config('aai.payment_instructions') ?: 'Hubungi sekretariat untuk nominal dan tujuan pembayaran.' }}</p>
                        <form class="stack" method="post" enctype="multipart/form-data" action="{{ route('member.proof') }}">
                            @csrf
                            <label class="field">Bukti pembayaran<input type="file" name="proof" accept="application/pdf,image/jpeg,image/png" required></label>
                            <div class="actions"><button class="btn btn-line" type="submit">Kirim bukti iuran</button></div>
                        </form>
                    @endif
                </section>
                @if ($member->editable())
                    <section class="panel">
                        <h2>Pengajuan kartu</h2>
                        <p class="intro">Simpan profil dan kirim bukti iuran sebelum mengajukan verifikasi akhir.</p>
                        <form method="post" action="{{ route('member.submit') }}">@csrf<button type="submit" class="btn btn-dark">Ajukan verifikasi</button></form>
                    </section>
                @endif
                @if ($member->stage === 'verified')
                    <section class="panel">
                        <h2>Privasi keanggotaan</h2>
                        <form class="stack" method="post" action="{{ route('member.visibility') }}">
                            @csrf
                            <label class="checkrow"><input type="checkbox" name="directory_visible" value="1" @checked($member->directory_visible)> Izinkan verifikasi nama dan status melalui kartu serta pencantuman di direktori anggota</label>
                            <div class="actions"><button type="submit" class="btn btn-line">Simpan pilihan</button></div>
                        </form>
                        <div class="actions"><a href="{{ route('direktori') }}" class="textlink">Buka direktori anggota</a></div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
