@extends('layouts.staff')
@section('title', 'Daftar anggota | AAI Officium Nobile')
@section('content')
@include('partials.staff-heading', [
    'title' => 'Daftar anggota',
    'description' => 'Cari profil, foto, dan berkas keanggotaan AAI.',
    'actionUrl' => route('staff.members.report'),
    'actionLabel' => 'Sebaran & ekspor',
])
@include('partials.feedback')
<section class="panel staff-panel">
        <form class="tabletools staff-filters" method="get" action="{{ route('staff.members') }}">
            <label class="field">Nama, NIA lengkap, email, atau kota<input type="search" name="q" maxlength="100" value="{{ $query }}"></label>
            <label class="field">Urutkan
                <select name="sort">
                    <option value="">Urutan bawaan</option>
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-dark" type="submit">Terapkan</button>
        </form>
        <p class="intro">{{ number_format($members->total(), 0, ',', '.') }} entri {{ $query !== '' ? 'ditemukan' : 'keanggotaan' }}</p>
        <div class="tablebox" role="region" aria-label="Daftar anggota" tabindex="0">
            <table class="legacy-table">
                <thead><tr><th scope="col">Anggota</th><th scope="col">NIA</th><th scope="col">Kota</th><th scope="col">Status keanggotaan</th><th scope="col">Berlaku sampai</th><th scope="col">Akun portal</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>
                                <div class="legacy-person">
                                    @if ($member['photo'])
                                        <img class="legacy-thumb" src="{{ $member['photo'] }}" loading="lazy" decoding="async" alt="" width="48" height="48">
                                    @else
                                        <span class="legacy-thumb legacy-placeholder" title="Foto tidak tersedia"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20v-1.5a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6V20"/></svg><span class="legacy-sr-only">Foto tidak tersedia</span></span>
                                    @endif
                                    <a class="textlink" href="{{ $member['detail'] }}">{{ $member['name'] }}</a>
                                </div>
                            </td>
                            <td>{{ $member['nia'] ?: '—' }}</td>
                            <td>{{ $member['city'] ?: '—' }}</td>
                            <td>{{ $member['status'] }}</td>
                            <td>
                                @if ($member['expiry'])
                                    <time datetime="{{ $member['expiry']->toDateString() }}">{{ $member['expiry']->format('d/m/Y') }}</time>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if ($member['account'])
                                    <a class="textlink" href="{{ $member['account'] }}">Lihat akun portal</a>
                                @elseif ($member['active'])
                                    Aktif
                                @else
                                    Belum diaktifkan
                                @endif
                            </td>
                            <td><div class="staff-row-actions">
                                <a class="textlink" href="{{ $member['pdf'] }}" aria-label="Unduh PDF anggota {{ $member['name'] }}">Unduh PDF</a>
                                <a class="textlink" href="{{ $member['delete'] }}" aria-label="Hapus anggota {{ $member['name'] }}">Hapus</a>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Tidak ada anggota yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $members])
</section>
@endsection
