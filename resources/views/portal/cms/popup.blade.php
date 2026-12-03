@extends('layouts.staff')
@section('title', 'Popup situs | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Popup situs', 'actionUrl' => route('staff.cms.popup.preview'), 'actionLabel' => 'Pratinjau popup'])
@include('portal.cms.tabs')
@include('partials.feedback')
<form method="post" action="{{ route('staff.cms.popup.update') }}" class="stack">
    @csrf
    @method('PUT')
    <section class="panel stack">
        <h2>Penayangan</h2>
        <div class="form-grid">
            <label class="field">Judul popup<input name="heading" value="{{ old('heading', $settings['heading']) }}" maxlength="80" required></label>
            <x-searchable-select id="popup-location" name="location" label="Tampilkan di">
                <option value="home" @selected(old('location', $settings['location']) === 'home')>Beranda</option>
                <option value="public" @selected(old('location', $settings['location']) === 'public')>Semua halaman publik</option>
            </x-searchable-select>
        </div>
        <p class="intro">Popup berita muncul sekali per sesi tab. Panel video tersedia di kanan bawah. Pada ponsel, pemutar muncul setelah pengunjung membuka panel.</p>
    </section>
    <div class="form-grid cms-popup-grid">
        <section class="panel stack">
            <h2>Berita</h2>
            <input type="hidden" name="news_enabled" value="0">
            <label class="checkrow"><input type="checkbox" name="news_enabled" value="1" @checked(old('news_enabled', $settings['news_enabled']))> Tampilkan berita</label>
            @php($selectedArticles = collect(old('news_enabled') === null ? $settings['article_ids'] : old('article_ids', [])))
            <fieldset class="stack cms-popup-articles" aria-describedby="popup-articles-hint">
                <legend>Artikel yang ditampilkan</legend>
                <p id="popup-articles-hint" class="intro">Pilih satu atau beberapa artikel untuk popup.</p>
                @forelse ($articles as $article)
                    <label class="checkrow">
                        <input type="checkbox" name="article_ids[]" value="{{ $article->id }}" @checked($selectedArticles->contains($article->id))>
                        {{ $article->title }}
                    </label>
                @empty
                    <p>Belum ada artikel terbit.</p>
                @endforelse
            </fieldset>
            <x-searchable-select id="popup-featured" name="featured_article_id" label="Artikel utama" placeholder="Cari artikel" described-by="popup-featured-hint">
                <option value="">Artikel terbaru</option>
                @foreach ($articles as $article)
                    <option value="{{ $article->id }}" @selected((string) old('featured_article_id', $settings['featured_article_id']) === (string) $article->id)>{{ $article->title }}</option>
                @endforeach
            </x-searchable-select>
            <p id="popup-featured-hint" class="intro">Artikel utama muncul pertama. Pastikan pilihannya dicentang di atas.</p>
        </section>
        <section class="panel stack">
            <h2>Video</h2>
            <input type="hidden" name="live_enabled" value="0">
            <label class="checkrow"><input type="checkbox" name="live_enabled" value="1" @checked(old('live_enabled', $settings['live_enabled']))> Tampilkan video</label>
            <input type="hidden" name="live_is_broadcast" value="0">
            <label class="checkrow"><input type="checkbox" name="live_is_broadcast" value="1" @checked(old('live_is_broadcast', $settings['live_is_broadcast']))> Siaran sedang berlangsung</label>
            <input type="hidden" name="live_autoplay" value="0">
            <label class="checkrow"><input type="checkbox" name="live_autoplay" value="1" @checked(old('live_autoplay', $settings['live_autoplay']))> Putar otomatis tanpa suara</label>
            <label class="field">Judul video<input name="live_title" value="{{ old('live_title', $settings['live_title']) }}" maxlength="120"></label>
            <label class="field">Tautan video<input type="url" name="youtube_url" value="{{ old('youtube_url', $settings['media_url'] ?? ($settings['video_id'] ? 'https://www.youtube.com/watch?v='.$settings['video_id'] : '')) }}" maxlength="500" aria-describedby="popup-video-hint"></label>
            <p id="popup-video-hint" class="intro">Gunakan tautan YouTube untuk siaran atau tautan HTTPS langsung ke file MP4 atau WebM.</p>
            <label class="field">Deskripsi singkat (opsional)<textarea name="live_description" rows="2" maxlength="400">{{ old('live_description', $settings['live_description']) }}</textarea></label>
        </section>
    </div>
    <div class="actions"><button class="btn btn-dark" type="submit">Simpan popup</button></div>
</form>
@endsection
