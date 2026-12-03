@props(['id', 'name', 'label', 'placeholder' => 'Cari pilihan', 'required' => false, 'describedBy' => null])

<div {{ $attributes->class('field') }} data-searchable-select>
    <label for="{{ $id }}">{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}" @required($required)
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        {{ $slot }}
    </select>
    <div class="searchable-select" data-select-search hidden>
        <input id="{{ $id }}-search" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false"
            aria-controls="{{ $id }}-results" autocomplete="off" placeholder="{{ $placeholder }}"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        <ul id="{{ $id }}-results" class="searchable-select-results" role="listbox" aria-label="{{ $label }}" hidden></ul>
        <p class="searchable-select-empty" role="status" hidden>Pilihan tidak ditemukan.</p>
    </div>
</div>

@pushOnce('scripts', 'searchable-select')
    <script defer src="{{ asset('aai/searchable-select.js') }}"></script>
@endPushOnce
