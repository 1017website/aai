@props(['name', 'label', 'value' => null, 'max' => null, 'required' => false])

<div class="field portal-date" data-portal-date>
    <label id="{{ $name }}-label" for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" type="date" name="{{ $name }}" value="{{ $value }}"
        @if ($max) max="{{ $max }}" @endif @required($required)>
    <button id="{{ $name }}-picker" type="button" class="portal-date-face" data-date-trigger hidden
        aria-haspopup="dialog" aria-controls="{{ $name }}-calendar"
        aria-labelledby="{{ $name }}-label {{ $name }}-value" aria-describedby="{{ $name }}-error">
        <span id="{{ $name }}-value" data-date-value>Pilih tanggal</span>
        <span class="portal-date-icon" aria-hidden="true"></span>
    </button>
    <p id="{{ $name }}-error" class="portal-date-error" data-date-error hidden></p>
    <dialog id="{{ $name }}-calendar" class="portal-calendar" aria-labelledby="{{ $name }}-calendar-title">
        <header class="portal-calendar-header">
            <h2 id="{{ $name }}-calendar-title">{{ $label }}</h2>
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
    </dialog>
</div>

@pushOnce('scripts', 'portal-calendar')
    <script defer src="{{ asset('aai/portal-calendar.js') }}"></script>
@endPushOnce
