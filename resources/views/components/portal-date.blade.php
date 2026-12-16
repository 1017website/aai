@props(['name', 'label', 'id' => null, 'value' => null, 'min' => null, 'max' => null, 'required' => false])
@php($id ??= $name)

<div class="field portal-date" data-portal-date>
    <label id="{{ $id }}-label" for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" type="date" name="{{ $name }}" value="{{ $value }}"
        @if ($min) min="{{ $min }}" @endif @if ($max) max="{{ $max }}" @endif @required($required)>
    <button id="{{ $id }}-picker" type="button" class="portal-date-face" data-date-trigger hidden
        aria-haspopup="dialog" aria-controls="{{ $id }}-calendar"
        aria-labelledby="{{ $id }}-label {{ $id }}-value" aria-describedby="{{ $id }}-error">
        <span id="{{ $id }}-value" data-date-value>Pilih tanggal</span>
        <span class="portal-date-icon" aria-hidden="true"></span>
    </button>
    <p id="{{ $id }}-error" class="portal-date-error" data-date-error hidden></p>
    <dialog id="{{ $id }}-calendar" class="portal-calendar" aria-labelledby="{{ $id }}-calendar-title">
        <header class="portal-calendar-header">
            <h2 id="{{ $id }}-calendar-title">{{ $label }}</h2>
            <button type="button" class="btn btn-line small" data-date-close>Tutup</button>
        </header>
        <div class="portal-calendar-navigation">
            <button type="button" data-date-previous aria-label="Bulan sebelumnya">‹</button>
            <select data-date-month aria-label="Bulan"></select>
            <input type="text" inputmode="numeric" maxlength="4" data-date-year aria-label="Tahun" autocomplete="off">
            <button type="button" data-date-next aria-label="Bulan berikutnya">›</button>
        </div>
        <table class="portal-calendar-days" aria-label="Hari dalam bulan">
            <thead><tr><th scope="col">Sen</th><th scope="col">Sel</th><th scope="col">Rab</th><th scope="col">Kam</th><th scope="col">Jum</th><th scope="col">Sab</th><th scope="col">Min</th></tr></thead>
            <tbody data-date-days></tbody>
        </table>
        <p class="intro" data-date-hint hidden></p>
        @unless ($required)
            <button type="button" class="btn btn-line small" data-date-clear>Kosongkan tanggal</button>
        @endunless
    </dialog>
</div>

@pushOnce('scripts', 'portal-calendar')
    <script defer src="{{ asset('aai/portal-calendar.js') }}?v={{ filemtime(public_path('aai/portal-calendar.js')) }}"></script>
@endPushOnce
