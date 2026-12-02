@extends('layouts.staff')
@section('title', 'CMS Situs | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'CMS Situs'])
@include('portal.cms.tabs')
<section class="panel cms-page-list" aria-label="Halaman publik">
    @foreach ($pages as $route => $page)
        <div class="cms-page-row">
            <a class="cms-page-name" href="{{ route('staff.cms.pages.edit', $route) }}">{{ $page['label'] }}</a>
            <div class="staff-row-actions">
                <a class="btn btn-line small" href="{{ route('staff.cms.pages.edit', $route) }}">Edit <span class="legacy-sr-only">{{ $page['label'] }}</span></a>
                <a class="textlink" href="{{ route($route) }}" target="_blank" rel="noopener">Lihat di situs <span class="legacy-sr-only">{{ $page['label'] }}</span></a>
            </div>
        </div>
    @endforeach
</section>
@endsection
