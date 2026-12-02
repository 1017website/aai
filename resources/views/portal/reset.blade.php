@extends('layouts.site')
@section('title', 'Atur kata sandi | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Atur kata sandi baru'])
<section class="content-section shell"><div class="form-card verification">
    @include('partials.feedback')
    <form class="stack" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="field">Email<input name="email" type="email" required value="{{ old('email', $email) }}" autocomplete="username"></label>
        @include('partials.password-fields')
        <div class="actions"><button class="btn btn-dark">Simpan kata sandi</button></div>
    </form>
</div></section>
@endsection
