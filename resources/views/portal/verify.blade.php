@extends('layouts.site')
@section('title', 'Verifikasi kartu | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Verifikasi kartu', 'description' => 'Periksa status keanggotaan menggunakan nomor pada kartu.'])
<section class="content-section shell">
    <div class="verification stack">
        <div class="form-card">
            @include('partials.feedback')
            <form class="stack" method="post" action="{{ route('verifikasi.search') }}">
                @csrf
                <label class="field">Nomor Induk Anggota<input name="nia" required maxlength="80" autocomplete="off"></label>
                <div class="actions"><button class="btn btn-dark" type="submit">Periksa kartu</button></div>
            </form>
        </div>
        @if ($searched ?? false)
            @if ($result)
                <section class="panel" role="status">
                    <h2>{{ $result['name'] }}</h2><p>{{ $result['status'] }}</p>
                </section>
            @else
                <p class="inline-note" role="status">Data kartu tidak tersedia untuk verifikasi. Periksa kembali NIA atau hubungi sekretariat.</p>
            @endif
        @endif
    </div>
</section>
@endsection
