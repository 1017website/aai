@extends('layouts.staff')
@section('title', 'Pratinjau popup | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Pratinjau popup'])
@include('portal.cms.tabs')
<div class="panel stack">
    @if ($announcement)
        @if ($announcement['news'])
            <div class="actions"><button class="btn btn-dark" type="button" data-reopen-announcement>Buka popup berita</button></div>
            @include('partials.site-announcement', ['forceOpen' => true])
        @endif
        @if ($announcement['broadcast'])
            <p>YouTube Live tampil di kanan bawah. Gunakan kontrol pemutar untuk memutar video atau menyalakan suara.</p>
            @include('partials.site-live', ['broadcast' => $announcement['broadcast'], 'forceOpen' => true])
        @endif
        <script defer src="{{ asset('aai/site-announcement.js') }}"></script>
    @else
        <p>Belum ada berita atau siaran yang aktif.</p>
    @endif
    <a class="textlink" href="{{ route('staff.cms.popup') }}">Kembali ke pengaturan</a>
</div>
@endsection
