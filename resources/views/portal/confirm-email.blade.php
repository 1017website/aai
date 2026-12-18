@extends('layouts.site')
@section('title', 'Konfirmasi email | AAI')
@section('content')
@php($changedEmail = auth()->user()->portal_session_version !== null)
@include('partials.heading', [
    'title' => 'Konfirmasi email',
    'description' => $changedEmail ? 'Kirim tautan ke email baru Anda, lalu buka tautannya untuk melanjutkan ke portal.'
        : 'Buka tautan yang dikirim ke email untuk melanjutkan ke portal.',
])
<section class="content-section shell"><div class="form-card verification">
    @include('partials.feedback')
    <div class="actions">
        <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn btn-dark" type="submit">{{ $changedEmail ? 'Kirim tautan konfirmasi' : 'Kirim ulang tautan' }}</button></form>
        @include('partials.logout')
    </div>
</div></section>
@endsection
