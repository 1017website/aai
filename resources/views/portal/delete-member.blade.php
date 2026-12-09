@extends('layouts.staff')
@section('title', 'Hapus anggota | AAI Officium Nobile')
@section('content')
@include('partials.staff-heading', ['title' => 'Hapus anggota'])
<section class="panel stack">
    <p>Hapus <strong>{{ $name }}</strong>@if ($nia) (NIA {{ $nia }})@endif dari daftar anggota?</p>
    <p>Setelah dihapus, akses sebagai anggota dan verifikasi kartu dihentikan. Riwayat iuran dan berkas tetap tersimpan.</p>
    <form class="actions" method="post" action="{{ $deleteUrl }}">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger" type="submit">Hapus anggota</button>
        <a class="btn btn-line" href="{{ route('staff.members', $filters) }}">Batal</a>
    </form>
</section>
@endsection
