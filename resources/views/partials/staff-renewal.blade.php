<section class="panel stack staff-renewal" id="masa-berlaku" aria-labelledby="renewal-heading">
    <h2 id="renewal-heading">Perpanjang masa berlaku</h2>
    <p class="intro">Perbarui tanggal akhir masa berlaku keanggotaan. Perpanjangan ini tidak dipungut biaya.</p>
    <div class="info-row"><span>Berlaku sampai</span><strong>{{ $currentExpiry?->format('d/m/Y') ?? 'Belum tercatat' }}</strong></div>
    <form class="stack small-gap" method="post" action="{{ $renewalUrl }}">
        @csrf
        <x-portal-date id="manual-expiry" name="manual_expires_on" label="Tanggal berlaku baru"
            :min="\App\Services\MembershipRenewal::earliestDate($currentExpiry)->toDateString()" :value="old('manual_expires_on')" required />
        <div class="actions"><button type="submit" class="btn btn-dark">Simpan perpanjangan</button></div>
    </form>
</section>
