@extends('layouts.site')
@section('title', 'Direktori anggota | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => 'Direktori anggota', 'description' => 'Cari rekan seprofesi berdasarkan nama atau kota cabang.'])
<section class="content-section shell">
    @include('partials.feedback')
    <form class="tabletools" method="get" action="{{ route('direktori') }}">
        <label class="field">Nama atau kota<input type="search" name="q" value="{{ $query }}" minlength="3" maxlength="80" required></label>
        <button class="btn btn-dark" type="submit">Cari anggota</button>
    </form>
    @if ($query !== '')
        <ul class="box-list directory-results">
            @forelse ($results as $result)
                <li><a class="choice" href="{{ $result['url'] }}">
                    <span><strong>{{ $result['name'] }}</strong>@if ($result['city'])<small>{{ $result['city'] }}</small>@endif</span>
                    <span aria-hidden="true">›</span>
                </a></li>
            @empty
                <li class="empty">Tidak ada anggota yang cocok. Masukkan minimal tiga karakter.</li>
            @endforelse
        </ul>
    @endif
</section>
@endsection
