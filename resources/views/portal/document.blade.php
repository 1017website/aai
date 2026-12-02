@extends(auth()->user()?->staff ? 'layouts.staff' : 'layouts.site')
@section('title', $title.' | AAI Officium Nobile')
@section('content')
@include('partials.heading', ['title' => $title, 'category' => 'Pratinjau berkas'])
<section class="content-section shell">
    <div class="actions legacy-back">
        <a class="btn btn-line" href="{{ $backUrl }}">Kembali ke detail</a>
        <a class="btn btn-dark" href="{{ $downloadUrl }}">Unduh berkas</a>
    </div>
    @if ($isPdf)
        <object class="document-pdf" data="{{ $previewUrl }}" type="application/pdf" title="Pratinjau {{ $title }}">
            <p>Pratinjau PDF tidak tersedia di browser ini. <a class="textlink" href="{{ $previewUrl }}">Buka PDF</a> atau unduh berkas.</p>
        </object>
    @else
        <figure class="panel document-image"><img src="{{ $previewUrl }}" alt="{{ $title }}"></figure>
    @endif
</section>
@endsection
