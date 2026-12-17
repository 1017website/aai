<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Sekretariat AAI')</title>
    <link rel="icon" href="{{ asset('aai/assets/aai-logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('aai/style.css') }}">
    <link rel="stylesheet" href="{{ asset('aai/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('aai/laravel.css') }}?v={{ filemtime(public_path('aai/laravel.css')) }}">
    <link rel="stylesheet" href="{{ asset('aai/staff.css') }}?v={{ filemtime(public_path('aai/staff.css')) }}">
    @stack('scripts')
</head>
<body class="staff-shell{{ request()->routeIs('staff.cms.*') ? ' staff-cms' : '' }}">
    <a class="skip" href="#isi">Langsung ke isi</a>
    <aside class="staff-sidebar">
        <a href="{{ route('sekretariat') }}" class="staff-brand">
            <img src="{{ asset('aai/assets/aai-logo.svg') }}" width="40" height="40" alt="">
            <span><strong>Sekretariat</strong><small>AAI Officium Nobile</small></span>
        </a>
        @php
            $detail = request()->routeIs('staff.show', 'staff.members.card');
            $tab = $detail ? request()->query('dari') : null;
            $tab = $tab === 'arsip' ? 'anggota' : $tab;
            $developer = auth()->user()->can('developer');
            $menu = [
                ['sekretariat', 'Ringkasan', request()->routeIs('sekretariat')],
                ['staff.applications', 'Pengajuan', request()->routeIs('staff.applications') || ($detail && !in_array($tab, ['iuran', 'anggota'], true))],
                ['staff.members', 'Anggota', $detail ? $tab === 'anggota' : request()->routeIs('staff.members', 'staff.members.*')],
                ['staff.dues', 'Iuran', request()->routeIs('staff.dues') || $tab === 'iuran'],
                ['staff.cms.index', 'CMS Situs', request()->routeIs('staff.cms.*')],
            ];
            if ($developer) {
                $menu[] = ['staff.users', 'Master User', request()->routeIs('staff.users*')];
            }
        @endphp
        <nav @class(['staff-nav', 'staff-nav-developer' => $developer]) aria-label="Menu sekretariat">
            @foreach ($menu as [$route, $label, $active])
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="staff-sidebar-footer">
            <a href="{{ route('beranda') }}" class="staff-public">Lihat situs AAI <span aria-hidden="true">↗</span></a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="staff-public">Keluar</button>
            </form>
        </div>
    </aside>
    <main id="isi" class="staff-main" tabindex="-1">
        @yield('content')
    </main>
    @include('partials.document-dialog')
</body>
</html>
