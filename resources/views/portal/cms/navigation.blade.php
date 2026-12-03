@extends('layouts.staff')
@section('title', 'Menu navigasi | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Menu navigasi', 'description' => 'Ubah nama, urutan, dan keterlihatan menu utama situs.'])
@include('portal.cms.tabs')
@include('partials.feedback')
<form class="panel stack" method="post" action="{{ route('staff.cms.navigation.update') }}">
    @csrf
    @method('PUT')
    <div class="cms-menu-rows">
        @foreach ($menu as $route => $item)
            <fieldset class="cms-menu-row">
                <legend>{{ config('aai_site.navigation.'.$route) }}</legend>
                <label class="field">Nama menu<input name="items[{{ $route }}][label]" maxlength="40" value="{{ old('items.'.$route.'.label', $item['label']) }}" required></label>
                <label class="field">Urutan<input type="number" min="1" max="{{ count($menu) }}" name="items[{{ $route }}][position]" value="{{ old('items.'.$route.'.position', $item['position']) }}" required></label>
                <x-searchable-select :id="'menu-visible-'.$loop->index" :name="'items['.$route.'][visible]'" label="Tampil di menu">
                    <option value="1" @selected((bool) old('items.'.$route.'.visible', $item['visible']))>Ya</option>
                    <option value="0" @selected(! old('items.'.$route.'.visible', $item['visible']))>Tidak</option>
                </x-searchable-select>
            </fieldset>
        @endforeach
    </div>
    <div class="actions"><button class="btn btn-dark" type="submit">Simpan menu</button><a class="btn btn-line" href="{{ route('beranda') }}" target="_blank" rel="noopener">Lihat situs</a></div>
</form>
@endsection
