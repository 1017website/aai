@extends('layouts.site')
@section('title', 'Detail direktori anggota | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => $name, 'category' => 'Direktori anggota'])
<section class="content-section shell">
    <div class="panel">
        <div class="info-row"><span>Kota atau kabupaten cabang</span><strong>{{ $city ?? 'Belum tercatat' }}</strong></div>
        <div class="info-row"><span>Status keanggotaan</span><strong>Terverifikasi</strong></div>
        <div class="actions">
            <a class="textlink" href="{{ route('direktori', ['q' => $query]) }}">Kembali ke direktori</a>
            @if ($staffUrl)<a class="btn btn-line" href="{{ $staffUrl }}">Buka detail Sekretariat</a>@endif
        </div>
    </div>
</section>
@endsection
