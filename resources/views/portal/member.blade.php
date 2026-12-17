@extends('layouts.site')
@section('title', 'Keanggotaan saya | AAI Officium Nobile')
@push('scripts')
    <script defer src="{{ asset('aai/member-forms.js') }}"></script>
@endpush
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
                    @if ($hasProfilePhoto)
                        <a class="portal-photo-link" href="{{ route('member.file', [$member, 'photo', 'pratinjau' => 1]) }}"
                            data-document-preview aria-label="Lihat foto profil">
                            <img class="portal-photo" src="{{ route('member.file', [$member, 'photo']) }}" alt="Foto profil anggota" width="96" height="96">
                        </a>
                    @endif
                </section>
                @if ($member->editable())
                    <section class="panel">
                        <h2>Lengkapi profil</h2>
                        <p class="intro">Semua kolom wajib diisi. Berkas yang sudah tersimpan boleh digunakan kembali.</p>
                        <form method="post" enctype="multipart/form-data" action="{{ route('member.profile') }}" class="stack" data-member-form>
                            @csrf
                            <div class="form-grid">
                                @include('partials.city-options', ['selectedCity' => old('city', $member->city)])
                                <x-portal-date name="oath_on" label="Tanggal sumpah advokat"
                                    :max="today()->toDateString()" :value="old('oath_on', $member->oath_on?->toDateString())" required />
                                <label class="field">Tempat pengambilan sumpah<input name="oath_location" maxlength="150" value="{{ old('oath_location', $member->oath_location) }}" required></label>
                                <label class="field">Nama kantor<input name="office" maxlength="200" value="{{ old('office', $member->office) }}" required></label>
                                <label class="field">Nama DPC 1<input name="dpc_one" maxlength="150" value="{{ old('dpc_one', $member->dpc_one) }}" required></label>
                                <label class="field">Nama DPC 2<input name="dpc_two" maxlength="150" value="{{ old('dpc_two', $member->dpc_two) }}" required></label>
                                <x-portal-file name="photo" label="Foto profil"
                                    :required="! $hasProfilePhoto"
                                    accept="image/jpeg,image/png,image/webp" formats="JPG, PNG, atau WebP · Maks. 4 MB" />
                                @foreach (['identity' => 'KTP', 'diploma' => 'Ijazah Sarjana Hukum', 'latest_diploma' => 'Ijazah pendidikan terakhir (ijazah kelanjutan)'] as $kind => $label)
                                    <div class="stack small-gap">
                                        <x-portal-file :name="$kind" :label="$label"
                                            :required="blank($member->$kind)"
                                            accept="application/pdf,image/jpeg,image/png" formats="PDF, JPG, atau PNG · Maks. 8 MB" />
                                        @if ($member->$kind)<a class="textlink" href="{{ route('member.file', [$member, $kind]) }}" data-document-preview>Lihat {{ $label }}</a>@endif
                                    </div>
                                @endforeach
                                <div class="stack small-gap">
                                    <x-portal-file name="bas_document" label="BAS (Berita Acara Sumpah) terbaru"
                                        :required="blank($member->bas_document)"
                                        accept="application/pdf,.pdf" formats="PDF · Maks. 8 MB" />
                                    @if ($member->bas_document)
                                        <a class="textlink" href="{{ route('member.file', [$member, 'bas_document']) }}" data-document-preview>Lihat BAS</a>
                                    @endif
                                </div>
                                @if ($member->oath_document)
                                    <div><a class="textlink" href="{{ route('member.file', [$member, 'oath_document']) }}" data-document-preview>Lihat dokumen sumpah yang tersimpan</a></div>
                                @endif
                            </div>
                            <div class="actions"><button type="submit" class="btn btn-line">Simpan profil</button></div>
                        </form>
                    </section>
                @endif
                @if ($member->hasIssuedCard())
                    <section class="panel">
                        <h2>Kartu anggota</h2>
                        <div class="info-row"><span>NIA</span><strong>{{ $member->nia }}</strong></div>
                        <div class="info-row"><span>Masa berlaku</span><strong>{{ $member->expires_on?->format('d/m/Y') ?? 'Belum tercatat' }}</strong></div>
                        <div class="actions"><a href="{{ route('member.card', $member) }}" class="btn btn-dark">Lihat kartu</a></div>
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
                    @if ($member->stage === 'verified' && $payments->first()?->status !== 'pending')
                        <p class="intro preserve-lines">{{ $paymentInstructions !== '' ? $paymentInstructions : 'Hubungi sekretariat untuk nominal dan tujuan pembayaran.' }}</p>
                        <form class="stack" method="post" enctype="multipart/form-data" action="{{ route('member.proof') }}" data-member-form>
                            @csrf
                            <x-portal-file name="proof" label="Bukti pembayaran" required
                                accept="application/pdf,image/jpeg,image/png" formats="PDF, JPG, atau PNG · Maks. 8 MB" />
                            <div class="actions"><button class="btn btn-line" type="submit">Kirim bukti iuran</button></div>
                        </form>
                    @endif
                </section>
                @if ($member->editable())
                    <section class="panel">
                        <h2>Pengajuan kartu</h2>
                        <p class="intro">Simpan profil dan berkas sebelum mengajukan verifikasi akhir. Pengajuan ini tidak dipungut biaya.</p>
                        <form method="post" action="{{ route('member.submit') }}" data-member-form>@csrf<button type="submit" class="btn btn-dark">Ajukan verifikasi</button></form>
                    </section>
                @endif
                @if ($member->stage === 'verified')
                    <section class="panel">
                        <h2>Privasi keanggotaan</h2>
                        <form class="stack" method="post" action="{{ route('member.visibility') }}" data-member-form>
                            @csrf
                            <label class="checkrow"><input type="checkbox" name="directory_visible" value="1" @checked($member->directory_visible)> Tampilkan nama saya pada hasil verifikasi kartu dan di direktori anggota</label>
                            <p class="intro">Pemegang QR dapat melihat status kartu. Verifikasi dengan NIA mengikuti pilihan di atas.</p>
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
