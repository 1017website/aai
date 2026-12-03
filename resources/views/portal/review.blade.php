@extends('layouts.staff')
@section('title', 'Periksa pengajuan | AAI Officium Nobile')
@section('content')
@php
    [$backRoute, $backLabel] = match (request()->query('dari')) {
        'iuran' => ['staff.dues', 'Kembali ke iuran'],
        'anggota' => ['staff.members', 'Kembali ke anggota'],
        default => ['staff.applications', 'Kembali ke pengajuan'],
    };
@endphp
@include('partials.staff-heading', ['title' => $member->user->name])
<section>
    <a class="textlink" href="{{ route($backRoute) }}">{{ $backLabel }}</a>
    @include('partials.feedback')
    <div class="portalcols">
        <div class="stack">
            <section class="panel">
                <h2>Data anggota</h2>
                @foreach (['Email' => $member->user->email, 'Tahap' => config('aai.stages.'.$member->stage), 'Asal' => $member->legacy_id ? 'Data lama' : 'Pendaftaran baru',
                    'Kota' => $member->city,'Tempat sumpah' => $member->oath_location, 'Tanggal sumpah' => $member->oath_on?->format('d/m/Y'),
                    'Kantor' => $member->office, 'Referensi 1' => $member->reference_one, 'Referensi 2' => $member->reference_two,
                    'NIA' => $member->nia, 'Masa berlaku' => $member->expires_on?->format('d/m/Y')] as $label => $value)
                    <div class="info-row"><span>{{ $label }}</span><strong>{{ $value ?: '—' }}</strong></div>
                @endforeach
                @if ($member->note)<p class="inline-note preserve-lines">{{ $member->note }}</p>@endif
                <div class="actions">
                    @foreach (['identity' => 'Identitas', 'diploma' => 'Ijazah', 'oath_document' => 'Dokumen sumpah', 'photo' => 'Foto profil'] as $kind => $label)
                        @if ($member->$kind || ($kind === 'photo' && $hasLegacyPhoto))
                            <a class="btn btn-line small" href="{{ route('member.file', [$member, $kind, 'pratinjau' => $kind === 'photo' ? 1 : null]) }}" data-document-preview>{{ $label }}</a>
                        @endif
                    @endforeach
                </div>
                @if ($member->stage === 'verified')<a class="textlink" href="{{ route('member.card', $member) }}">Lihat kartu</a>@endif
            </section>
            @if (in_array($member->stage, ['screen', 'review'], true))
                <section class="panel">
                    <h2>{{ $member->stage === 'screen' ? 'Peninjauan awal' : 'Verifikasi akhir' }}</h2>
                    <form class="stack" method="post" action="{{ route('staff.update', $member) }}">
                        @csrf
                        <label class="field">Catatan untuk penolakan atau perbaikan<textarea name="note" maxlength="1000" rows="3">{{ old('note') }}</textarea></label>
                        <div class="actions">
                            @if ($member->stage === 'screen')
                                <button class="btn btn-dark" name="decision" value="approve" type="submit">Setujui pendaftaran</button>
                                <button class="btn btn-danger" name="decision" value="reject" type="submit">Tolak pendaftaran</button>
                            @else
                                <button class="btn btn-line" name="decision" value="revise" type="submit">Minta perbaikan</button>
                            @endif
                        </div>
                    </form>
                    @if ($member->stage === 'review' && $member->payments->contains('status', 'paid'))
                        <hr class="section-divider">
                        <form class="stack" method="post" action="{{ route('staff.update', $member) }}">
                            @csrf
                            <input type="hidden" name="decision" value="issue">
                            <label class="field">NIA resmi<input name="nia" value="{{ old('nia', $suggestedNia) }}" maxlength="80" required></label>
                            <label class="field">Berlaku sampai<input type="date" name="expires_on" value="{{ old('expires_on') }}" min="{{ today()->toDateString() }}" required></label>
                            <div class="actions"><button class="btn btn-dark" type="submit">Terbitkan kartu</button></div>
                        </form>
                    @endif
                </section>
            @endif
        </div>
        <aside class="panel">
            <h2>Bukti iuran</h2>
            @forelse ($member->payments as $payment)
                <div class="info-row" id="iuran-{{ $payment->id }}">
                    <a class="textlink" href="{{ route('payment.proof', $payment) }}" data-document-preview>Lihat bukti · {{ $payment->created_at->format('d/m/Y') }}</a>
                    <strong>{{ config('aai.payments.'.$payment->status) }}</strong>
                </div>
                @if ($payment->note)<p class="inline-note preserve-lines">{{ $payment->note }}</p>@endif
                @if ($payment->status === 'pending')
                    <form class="stack small-gap" method="post" action="{{ route('staff.payment', [$member, $payment]) }}">
                        @csrf
                        @if ($member->stage === 'verified')
                            <label class="field">Tanggal berlaku baru jika disetujui<input type="date" name="expires_on" min="{{ today()->toDateString() }}"></label>
                        @endif
                        <label class="field">Catatan jika bukti dikembalikan<textarea name="note" maxlength="1000" rows="2"></textarea></label>
                        <div class="actions"><button class="btn btn-dark small" name="decision" value="paid" type="submit">Konfirmasi iuran</button><button class="btn btn-line small" name="decision" value="rejected" type="submit">Kembalikan bukti</button></div>
                    </form>
                @endif
            @empty
                <p class="intro">Belum ada bukti yang dikirim.</p>
            @endforelse
        </aside>
    </div>
</section>
@endsection
