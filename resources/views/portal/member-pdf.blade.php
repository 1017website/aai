<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Profil anggota AAI</title>
    <style>
        @page { margin: 40pt 45pt 49pt; }
        body { margin: 0; color: #172534; font: 10pt/1.4 "DejaVu Sans", sans-serif; }
        .masthead { padding: 0 0 9pt; border-bottom: 2pt solid #8b6638; color: #425468; font-size: 10pt; }
        .profile { padding: 11pt 0 10pt; }
        .profile table { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .profile td { padding: 0; vertical-align: top; }
        .profile .portrait { width: 100pt; padding-left: 18pt; text-align: center; }
        .portrait img { max-width: 100pt; max-height: 118pt; }
        .title { margin: 0 0 2pt; color: #425468; font-size: 10pt; }
        h1 { margin: 0 0 9pt; font-size: 21pt; line-height: 1.14; overflow-wrap: break-word; }
        h2 { margin: 11pt 0 3pt; padding: 5pt 7pt; background: #edf1f5; font-size: 10pt; }
        h2, h3 { page-break-after: avoid; }
        h3 { margin: 7pt 0 1pt; font-size: 10pt; }
        .field { margin: 0; padding: 3pt 7pt; border-bottom: .5pt solid #e0e5ea; overflow-wrap: break-word; }
        .field strong { color: #425468; }
        .value { white-space: pre-line; }
    </style>
</head>
<body>
    <div class="masthead">AAI Officium Nobile</div>
    <div class="profile">
        <table role="presentation">
            <tr>
                <td>
                    <p class="title">Profil anggota</p>
                    <h1>{{ $name }}</h1>
                    <p class="field"><strong>NIA</strong> &nbsp; {{ $nia ?: 'Belum tercatat' }}</p>
                    <p class="field"><strong>Status keanggotaan</strong> &nbsp; {{ $status }}</p>
                    <p class="field"><strong>Berlaku sampai</strong> &nbsp; {{ $expiry?->format('d/m/Y') ?? 'Belum tercatat' }}</p>
                </td>
                @if ($photo)
                    <td class="portrait"><img src="{{ $photo }}" alt="Foto profil {{ $name }}"></td>
                @endif
            </tr>
        </table>
    </div>
    @foreach ($sections as $title => $fields)
        <h2>{{ $title }}</h2>
        @foreach ($fields as $label => $value)
            <p class="field"><strong>{{ $label }}</strong> &nbsp; <span class="value">{{ filled($value) ? $value : 'Belum tercatat' }}</span></p>
        @endforeach
    @endforeach
    @if ($payments->isNotEmpty())
        <h2>Riwayat iuran portal</h2>
        @foreach ($payments as $payment)
            <h3>{{ $payment->created_at?->format('d/m/Y') }}</h3>
            <p class="field"><strong>Status</strong> &nbsp; {{ config('aai.payments.'.$payment->status) }}</p>
            @if ($payment->expires_on)
                <p class="field"><strong>Perpanjangan sampai</strong> &nbsp; {{ \Illuminate\Support\Carbon::parse($payment->expires_on)->format('d/m/Y') }}</p>
            @endif
            @if ($payment->note)
                <p class="field"><strong>Catatan</strong> &nbsp; <span class="value">{{ $payment->note }}</span></p>
            @endif
        @endforeach
    @endif
</body>
</html>
