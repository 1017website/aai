@extends('layouts.staff')
@section('title', 'Artikel situs | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Artikel', 'actionUrl' => route('staff.cms.articles.create'), 'actionLabel' => 'Tulis artikel'])
@include('portal.cms.tabs')
@include('partials.feedback')
<section class="panel">
    <form class="tabletools staff-filters" method="get" action="{{ route('staff.cms.articles') }}">
        <label class="field">Judul artikel<input type="search" name="q" maxlength="120" value="{{ $query }}"></label>
        <button class="btn btn-dark" type="submit">Cari</button>
    </form>
    @if ($articles->isEmpty())
        <p class="staff-empty">Tidak ada artikel yang cocok.</p>
    @else
        <div class="tablebox" role="region" aria-label="Daftar artikel" tabindex="0">
            <table><thead><tr><th scope="col">Judul</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead><tbody>
            @foreach ($articles as $article)
                <tr><td><a class="textlink" href="{{ route('staff.cms.articles.edit', $article) }}">{{ $article->title }}</a></td>
                    <td>{{ $article->category }}</td><td>{{ $article->is_published ? 'Terbit' : 'Draf' }}</td>
                    <td><div class="staff-row-actions">
                        @if ($article->is_published)<a class="textlink" href="{{ route('baca', $article->slug) }}" target="_blank" rel="noopener">Lihat</a>@endif
                        <a class="textlink" href="{{ route('staff.cms.articles.delete', $article) }}">Hapus</a>
                    </div></td>
                </tr>
            @endforeach
            </tbody></table>
        </div>
        @include('partials.pager', ['items' => $articles])
    @endif
</section>
@endsection
