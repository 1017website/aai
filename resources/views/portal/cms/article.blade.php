@extends('layouts.staff')
@section('title', ($article ? 'Edit artikel' : 'Tulis artikel').' | AAI')
@push('scripts')<script defer src="{{ asset('aai/cms-article.js') }}"></script>@endpush
@section('content')
@include('partials.staff-heading', ['title' => $article ? 'Edit artikel' : 'Tulis artikel'])
@include('portal.cms.tabs')
@include('partials.feedback')
@php
    $sections = old('sections', collect($article?->story()['sections'] ?? [['', '']])
        ->map(fn ($part) => ['heading' => $part[0], 'body' => $part[1]])->all());
    $sections = is_array($sections) && $sections ? array_values($sections) : [['heading' => '', 'body' => '']];
@endphp
<form method="post" action="{{ $article ? route('staff.cms.articles.update', $article) : route('staff.cms.articles.store') }}" enctype="multipart/form-data" class="panel stack">
    @csrf
    @if ($article) @method('PUT') @endif
    <div class="form-grid">
        <label class="field span2">Judul<input name="title" value="{{ old('title', $article?->title) }}" maxlength="120" required></label>
        <x-searchable-select id="article-category" name="category" label="Kategori">
            @foreach (\App\Models\Publication::CATEGORIES as $category)<option @selected($category === old('category', $article?->category))>{{ $category }}</option>@endforeach
        </x-searchable-select>
        <x-searchable-select id="article-image" name="image" label="Pilihan gambar sampul">
            @if ($article)<option value="keep" @selected(old('image', 'keep') === 'keep')>Pertahankan gambar saat ini</option>@endif
            @foreach (\App\Models\Publication::IMAGES as $image => $label)
                <option value="{{ $image }}" @selected($image === old('image', $article ? 'keep' : \App\Models\Publication::DEFAULT_IMAGE))>{{ $label }}</option>
            @endforeach
        </x-searchable-select>
        <label class="field span2">Unggah gambar sampul
            <input type="file" name="image_upload" accept="image/jpeg,image/png,image/webp" aria-describedby="article-image-help">
            <small id="article-image-help">JPG, PNG, atau WebP hingga 5 MB. Unggahan akan menjadi gambar sampul.</small>
        </label>
        @if ($article)
            <figure class="cms-article-cover span2">
                <img src="{{ $article->imageUrl() }}" alt="{{ $article->alt ?? '' }}" width="280" height="175">
                <figcaption>Gambar sampul saat ini</figcaption>
            </figure>
        @endif
        <label class="field span2">Deskripsi gambar (opsional)<input name="alt" maxlength="200" value="{{ old('alt', $article?->alt) }}"></label>
        <label class="field span2">Ringkasan<input name="summary" maxlength="240" value="{{ old('summary', $article?->summary) }}" required></label>
    </div>
    <div class="stack" data-article-parts>
        @foreach ($sections as $index => $part)
            <fieldset class="cms-article-part" data-article-part>
                <label class="field">Subjudul bagian (opsional)<input name="sections[{{ $index }}][heading]" maxlength="160" value="{{ is_array($part) && is_string($part['heading'] ?? null) ? $part['heading'] : '' }}"></label>
                <label class="field">Isi bagian<textarea name="sections[{{ $index }}][body]" rows="5" maxlength="12000">{{ is_array($part) && is_string($part['body'] ?? null) ? $part['body'] : '' }}</textarea></label>
                <button class="btn btn-line small" type="button" data-remove-part hidden>Hapus bagian</button>
            </fieldset>
        @endforeach
    </div>
    <template id="cms-article-part">
        <fieldset class="cms-article-part" data-article-part>
            <label class="field">Subjudul bagian (opsional)<input data-part-field="heading" maxlength="160"></label>
            <label class="field">Isi bagian<textarea data-part-field="body" rows="5" maxlength="12000"></textarea></label>
            <button class="btn btn-line small" type="button" data-remove-part>Hapus bagian</button>
        </fieldset>
    </template>
    <div class="actions"><button class="btn btn-line small" type="button" data-add-part hidden>Tambah bagian</button></div>
    <x-searchable-select id="article-status" name="is_published" label="Status" class="cms-article-status">
        <option value="0" @selected(!old('is_published', $article?->is_published))>Draf</option>
        <option value="1" @selected((bool) old('is_published', $article?->is_published))>Terbit</option>
    </x-searchable-select>
    <div class="actions">
        <button class="btn btn-dark" type="submit">Simpan artikel</button>
        <a class="btn btn-line" href="{{ route('staff.cms.articles') }}">Kembali ke artikel</a>
        @if ($article?->is_published)<a class="textlink" href="{{ route('baca', $article->slug) }}" target="_blank" rel="noopener">Lihat di situs</a>@endif
    </div>
</form>
@endsection
