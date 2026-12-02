@extends('layouts.site')
@section('title', 'Konfirmasi email | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Konfirmasi email', 'description' => 'Buka tautan yang dikirim ke email untuk melanjutkan ke portal.'])
<section class="content-section shell"><div class="form-card verification">
    @include('partials.feedback')
    <div class="actions">
        <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn btn-dark" type="submit">Kirim ulang tautan</button></form>
        @include('partials.logout')
    </div>
</div></section>
@endsection
