@extends('layouts.staff')
@section('title', 'Hapus artikel | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Hapus artikel'])
@include('portal.cms.tabs')
<section class="panel stack">
    <p>Hapus artikel <strong>{{ $article->title }}</strong> dari situs?</p>
    <form class="actions" method="post" action="{{ route('staff.cms.articles.destroy', $article) }}">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger" type="submit">Hapus artikel</button>
        <a class="btn btn-line" href="{{ route('staff.cms.articles') }}">Batal</a>
    </form>
</section>
@endsection
