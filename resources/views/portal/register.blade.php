@extends('layouts.site')
@section('title', 'Pendaftaran anggota | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Pendaftaran anggota', 'description' => 'Ajukan keanggotaan baru kepada sekretariat.'])
<section class="content-section shell split">
    <div class="form-card">
        <h2>Data pendaftaran</h2>
        @include('partials.feedback')
        <form class="stack" method="post" action="{{ route('register.store') }}">
            @csrf
            <div class="form-grid">
                <label class="field">Nama lengkap dan gelar<input name="name" value="{{ old('name') }}" maxlength="150" autocomplete="name" required></label>
                <label class="field">Email<input name="email" type="email" value="{{ old('email') }}" maxlength="100" autocomplete="email" required></label>
                <label class="field">Kota atau kabupaten cabang<select name="city" required>@include('partials.city-options', ['selectedCity' => old('city')])</select></label>
                <label class="field">Tanggal sumpah advokat<input name="oath_on" type="date" value="{{ old('oath_on') }}" max="{{ today()->toDateString() }}" required></label>
                <label class="field span2">Tempat pengambilan sumpah<input name="oath_location" value="{{ old('oath_location') }}" maxlength="150" required></label>
                @include('partials.password-fields')
            </div>
            <div class="actions"><button class="btn btn-dark" type="submit">Ajukan pendaftaran</button><a class="textlink" href="{{ route('privasi') }}">Privasi data</a></div>
        </form>
    </div>
    <aside class="aside"><h3>Sudah punya NIA?</h3><p>Gunakan email yang terdaftar di data keanggotaan lama.</p><a class="textlink" href="{{ route('activation.request') }}">Aktivasi akun lama</a></aside>
</section>
@endsection
