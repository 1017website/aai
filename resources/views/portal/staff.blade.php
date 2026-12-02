@extends('layouts.staff')
@section('title', 'Ringkasan sekretariat | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Ringkasan', 'description' => 'Pantau pengajuan anggota dan iuran yang menunggu tindakan.'])
@include('partials.feedback')
<div class="staff-metrics">
    @foreach ([
        ['Pendaftaran baru', $counts['screen'] ?? 0, route('staff.applications', ['stage' => 'screen'])],
        ['Verifikasi akhir', $counts['review'] ?? 0, route('staff.applications', ['stage' => 'review'])],
        ['Iuran menunggu', $pendingPayments, route('staff.dues')],
        ['Data anggota', $memberCount, route('staff.members')],
    ] as [$label, $count, $url])
        <a class="staff-metric" href="{{ $url }}">
            <span>{{ $label }}</span><strong>{{ number_format($count, 0, ',', '.') }}</strong><span class="staff-metric-arrow" aria-hidden="true">→</span>
        </a>
    @endforeach
</div>
<section class="panel staff-panel">
    <div class="staff-panel-head"><h2>Pengajuan perlu ditinjau</h2><a class="textlink" href="{{ route('staff.applications') }}">Lihat semua pengajuan</a></div>
    @if ($recent->isEmpty())
        <p class="staff-empty"><strong>Belum ada pengajuan yang perlu ditinjau.</strong><span>Pendaftaran baru dan pengajuan verifikasi akhir akan muncul di sini.</span></p>
    @else
        <div class="tablebox" tabindex="0" aria-label="Pengajuan perlu ditinjau" role="region">
            <table><thead><tr><th scope="col">Nama</th><th scope="col">Kota</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead><tbody>
                @foreach ($recent as $member)
                    <tr>
                        <td><strong>{{ $member->user->name }}</strong></td>
                        <td>{{ $member->city ?: '—' }}</td>
                        <td>{{ config('aai.stages.'.$member->stage) }}</td>
                        <td><a class="textlink" href="{{ route('staff.show', $member) }}">Periksa</a></td>
                    </tr>
                @endforeach
            </tbody></table>
        </div>
    @endif
</section>
@endsection
