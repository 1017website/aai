@extends('layouts.site')

@section('title', 'Halaman tidak ditemukan | AAI Officium Nobile')
@section('content')
<section class="page-heading"><div class="shell"><nav aria-label="Jejak halaman" class="crumb"><a href="{{ route('beranda') }}">Beranda</a><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg><span>Halaman tidak ditemukan</span></nav><h1>Halaman tidak ditemukan</h1></div></section><section class="content-section shell"><a href="{{ route('beranda') }}" class="btn btn-dark">Kembali ke beranda</a></section>

@endsection
