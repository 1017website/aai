@extends('layouts.staff')
@section('title', 'Pemeliharaan CMS | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Pemeliharaan'])
@include('portal.cms.tabs')
@include('partials.feedback')

@if (! $enabled)
    <p class="inline-note">Perintah dari CMS dinonaktifkan. Aktifkan <code>AAI_CMS_MAINTENANCE_ENABLED</code> di pengaturan hosting untuk menjalankannya dari panel.</p>
@endif

<section class="panel cms-page-list" aria-label="Perintah pemeliharaan">
    @foreach ($commands as $command => [$description])
        <div class="cms-page-row cms-maintenance-row">
            <div>
                <strong class="cms-page-name"><code>php artisan {{ $command }}</code></strong>
                <p class="intro">{{ $description }}</p>
                @if ($command === 'storage:link')
                    <p class="intro">{{ $storageLinked ? 'Tautan publik aktif.' : 'Tautan publik belum dibuat.' }} Arsip anggota tetap di <code>storage/app/private/member</code>.</p>
                @endif
            </div>
            @if ($enabled)
                <form method="post" action="{{ route('staff.cms.maintenance.run') }}">
                    @csrf
                    <input type="hidden" name="command" value="{{ $command }}">
                    <button class="btn btn-line small" type="submit">Jalankan <span class="legacy-sr-only">{{ $command }}</span></button>
                </form>
            @endif
        </div>
    @endforeach
</section>

@if ($result = session('maintenance_result'))
    <section class="panel cms-programs" role="status">
        <h2><code>php artisan {{ $result['command'] }}</code></h2>
        <p>{{ $result['success'] ? 'Perintah selesai.' : 'Perintah gagal. Periksa hasil di bawah atau log aplikasi.' }}</p>
        @if ($result['output'] !== '')
            <pre class="cms-maintenance-output">{{ $result['output'] }}</pre>
        @endif
    </section>
@endif
@endsection
