<nav class="cms-tabs" aria-label="Menu CMS">
    <a href="{{ route('staff.cms.index') }}" @if (request()->routeIs('staff.cms.index', 'staff.cms.programs.*') || (request()->routeIs('staff.cms.pages.*') && request()->route('page') !== 'tampilan-umum')) aria-current="page" @endif>Halaman</a>
    <a href="{{ route('staff.cms.navigation') }}" @if (request()->routeIs('staff.cms.navigation*')) aria-current="page" @endif>Menu navigasi</a>
    <a href="{{ route('staff.cms.articles') }}" @if (request()->routeIs('staff.cms.articles*')) aria-current="page" @endif>Artikel</a>
    <a href="{{ route('staff.cms.pages.edit', 'tampilan-umum') }}" @if (request()->route('page') === 'tampilan-umum') aria-current="page" @endif>Tampilan umum</a>
    <a href="{{ route('staff.cms.popup') }}" @if (request()->routeIs('staff.cms.popup*')) aria-current="page" @endif>Popup</a>
    <a href="{{ route('staff.cms.payments') }}" @if (request()->routeIs('staff.cms.payments*')) aria-current="page" @endif>Pembayaran</a>
    @can('developer')
        <a href="{{ route('staff.cms.maintenance') }}" @if (request()->routeIs('staff.cms.maintenance*')) aria-current="page" @endif>Pemeliharaan</a>
    @endcan
</nav>
