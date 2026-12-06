@extends('layouts.site')
@section('title', 'Hasil verifikasi kartu | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Hasil verifikasi kartu'])
<section class="content-section shell">
    <div class="verification">
        <section class="panel stack" aria-labelledby="card-status">
            @if (! $result)
                <h2 id="card-status">Kartu tidak dapat diverifikasi</h2>
                <p>Status kartu ini tidak tersedia.</p>
            @elseif ($result['active'])
                <h2 id="card-status">Kartu valid</h2>
                <p>Anggota terdaftar di AAI dan kartu masih aktif.</p>
            @else
                <h2 id="card-status">{{ $result['status'] }}</h2>
                <p>Anggota terdaftar di AAI. Sekretariat dapat membantu memeriksa masa berlaku kartu.</p>
            @endif
            @if ($result)
                @if ($result['name'] !== null)
                    <p><strong>Nama anggota</strong><br>{{ $result['name'] }}</p>
                @else
                    <p class="intro">Pengaturan privasi anggota membatasi hasil ini pada status kartu.</p>
                @endif
            @endif
            @if (! ($result['active'] ?? false))
                <div class="actions"><a class="btn btn-line" href="{{ route('kontak') }}">Hubungi sekretariat</a></div>
            @endif
        </section>
    </div>
</section>
@endsection
