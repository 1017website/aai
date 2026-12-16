@extends('layouts.site')
@section('title', 'Aktivasi akun lama | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Aktivasi akun lama', 'description' => 'Aktifkan akun portal satu kali menggunakan NIA. Tautan aktivasi dikirim ke email yang tercatat pada keanggotaan.'])
<section class="content-section shell"><div class="form-card verification">
    @include('partials.feedback')
    <form class="stack" method="post" action="{{ route('activation.send') }}">
        @csrf
        <label class="field">Nomor Induk Anggota<input name="nia" value="{{ old('nia') }}" required maxlength="80" autocomplete="off"></label>
        <div class="actions"><button class="btn btn-dark" type="submit">Kirim tautan aktivasi</button><a class="textlink" href="{{ route('kontak') }}">Belum punya email atau perlu memperbarui email?</a></div>
    </form>
</div></section>
@endsection
