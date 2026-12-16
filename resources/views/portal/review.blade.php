@extends('layouts.staff')
@section('title', 'Periksa pengajuan | AAI Officium Nobile')
@section('content')
@php
    [$backRoute, $backLabel] = match (request()->query('dari')) {
        'iuran' => ['staff.dues', 'Kembali ke iuran'],
        'anggota' => ['staff.members', 'Kembali ke anggota'],
        default => ['staff.applications', 'Kembali ke pengajuan'],
    };
    $filters = $backRoute === 'staff.members' ? request()->only('q', 'sort', 'page') : [];
@endphp
@include('partials.staff-heading', ['title' => $member->user->name,
    'actionUrl' => $member->hasIssuedCard() ? route('member.card', ['member' => $member, 'dari' => request()->query('dari')]) : null,
    'actionLabel' => 'Lihat dan cetak kartu'])
<section>
    <div class="actions">
        <a class="textlink" href="{{ route($backRoute, $filters) }}">{{ $backLabel }}</a>
        <a class="btn btn-line small" href="{{ route('staff.members.pdf', $member) }}">Unduh PDF</a>
    </div>
    @include('partials.feedback')
    <div class="portalcols">
        <div class="stack">
            @if ($member->stage === 'verified')
                @include('partials.staff-renewal', [
                    'currentExpiry' => $member->expires_on,
                    'renewalUrl' => route('staff.members.renew', ['member' => $member, 'dari' => request()->query('dari')] + $filters),
                ])
            @endif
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
                    @foreach (['identity' => 'Identitas', 'diploma' => 'Ijazah', 'oath_document' => 'Dokumen sumpah',
                        'bas_document' => 'BAS (Berita Acara Sumpah)', 'photo' => 'Foto profil'] as $kind => $label)
                        @if ($member->$kind || ($kind === 'photo' && $hasLegacyPhoto))
                            <a class="btn btn-line small" href="{{ route('member.file', [$member, $kind, 'pratinjau' => $kind === 'photo' ? 1 : null]) }}" data-document-preview>{{ $label }}</a>
                        @endif
                    @endforeach
                </div>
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
                            <x-portal-date id="issue-expiry" name="expires_on" label="Berlaku sampai"
                                :min="today()->toDateString()" :value="old('expires_on')" required />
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
                            <x-portal-date :id="'renewal-expiry-'.$payment->id" name="expires_on" label="Tanggal berlaku baru jika disetujui"
                                :min="\App\Services\MembershipRenewal::earliestDate($member->expires_on)->toDateString()"
                                :value="old('expires_on')" />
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
