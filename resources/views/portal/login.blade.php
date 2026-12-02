@extends('layouts.site')
@section('title', 'Portal Anggota | AAI Officium Nobile')
@section('content')
<section class="content-section shell">
    <div class="login-layout">
        <div class="auth-side">
            <img src="{{ asset('aai/assets/aai-logo.svg') }}" alt="Logo AAI" width="60" height="60">
            <div><h1>Portal anggota</h1><p>Akses profil, status verifikasi, dan kartu keanggotaan Anda.</p></div>
            <small>Asosiasi Advokat Indonesia</small>
        </div>
        <div class="form-card">
            <h2>Masuk ke portal</h2>
            @include('partials.feedback')
            <form class="stack" method="post" action="{{ route('login.store') }}">
                @csrf
                <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
                <label class="field">Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
                <div class="actions"><button class="btn btn-dark" type="submit">Masuk</button><a class="textlink" href="{{ route('password.request') }}">Lupa kata sandi</a></div>
            </form>
            <hr class="section-divider">
            <div class="box-list">
                <a class="choice" href="{{ route('activation.request') }}"><span><strong>Aktivasi akun lama</strong><small>Untuk anggota yang sudah memiliki NIA.</small></span></a>
                <a class="choice" href="{{ route('daftar') }}"><span><strong>Daftar anggota baru</strong><small>Ajukan keanggotaan untuk diperiksa sekretariat.</small></span></a>
            </div>
        </div>
    </div>
</section>
@endsection
