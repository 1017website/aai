@extends('layouts.site')
@section('title', 'Pemulihan kata sandi | AAI')
@section('content')
@include('partials.heading', ['title' => 'Pemulihan kata sandi', 'description' => 'Masukkan email yang digunakan untuk masuk ke portal.'])
<section class="content-section shell"><div class="form-card verification">
    @include('partials.feedback')
    <form class="stack" method="post" action="{{ route('password.email') }}">
        @csrf
        <label class="field">Email<input name="email" type="email" required value="{{ old('email') }}" autocomplete="email"></label>
        <div class="actions"><button class="btn btn-dark">Kirim tautan pemulihan</button><a class="textlink" href="{{ route('portal') }}">Kembali ke portal</a></div>
    </form>
    <p class="intro">Email lama tidak bisa diakses? <a class="textlink" href="{{ route('kontak') }}">Hubungi Sekretariat</a> dan siapkan NIA serta alamat email baru yang bisa Anda buka.</p>
</div></section>
@endsection
