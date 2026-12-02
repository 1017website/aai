@extends('layouts.site')
@section('title', 'Aktifkan akun | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Aktifkan akun anggota', 'description' => 'Buat kata sandi untuk mengakses portal AAI.'])
<section class="content-section shell"><div class="form-card verification">
    @include('partials.feedback')
    <form class="stack" method="post" action="{{ $signedUrl }}">
        @csrf
        @include('partials.password-fields')
        <div class="actions"><button class="btn btn-dark" type="submit">Aktifkan akun</button></div>
    </form>
</div></section>
@endsection
