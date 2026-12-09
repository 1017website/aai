@extends('layouts.staff')
@section('title', 'Sebaran anggota | AAI')
@section('content')
@include('partials.staff-heading', [
    'title' => 'Sebaran anggota',
    'description' => 'Rekap kota dan kabupaten dari data anggota portal dan arsip lama.',
    'actionUrl' => route('staff.members.export', ['kota' => $city ?: null]),
    'actionLabel' => 'Unduh Excel lengkap',
])
@include('partials.feedback')
<div class="staff-member-totals">
    @foreach ([
        'Entri keanggotaan' => $total,
        'Kota dan kabupaten tercatat' => $knownCities,
        'Wilayah belum tercatat' => $unknown,
    ] as $label => $value)
        <div class="staff-metric">
            <span>{{ $label }}</span>
            <strong>{{ number_format($value, 0, ',', '.') }}</strong>
        </div>
    @endforeach
</div>
<section class="panel staff-panel">
    <form class="tabletools staff-filters" method="get" action="{{ route('staff.members.report') }}">
        <x-searchable-select id="report-city" name="kota" label="Kota atau kabupaten" placeholder="Cari kota atau kabupaten">
            <option value="">Semua wilayah</option>
            @foreach ($cities as $name)
                <option value="{{ $name }}" @selected($city === $name)>{{ $name }}</option>
            @endforeach
        </x-searchable-select>
        <button class="btn btn-dark" type="submit">Terapkan filter</button>
    </form>
    <div class="staff-panel-head">
        <h2>Jumlah per wilayah</h2>
        <span>{{ number_format(array_sum($shown), 0, ',', '.') }} entri ditampilkan</span>
    </div>
    @if ($shown)
        @php($largest = max($shown))
        <div class="tablebox" role="region" aria-label="Jumlah anggota per wilayah" tabindex="0">
            <table class="staff-member-distribution">
                <thead><tr><th scope="col">Kota atau kabupaten</th><th scope="col">Jumlah</th></tr></thead>
                <tbody>
                    @foreach ($shown as $name => $count)
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            <td><div class="staff-distribution-count">
                                <meter aria-hidden="true" min="0" max="{{ $largest }}" value="{{ $count }}"></meter>
                                <strong>{{ number_format($count, 0, ',', '.') }}</strong>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p>Belum ada data untuk wilayah ini.</p>
    @endif
</section>
@endsection
