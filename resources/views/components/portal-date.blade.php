@props(['name', 'label', 'value' => null, 'max' => null, 'required' => false])

<label class="field">
    {{ $label }}
    <span class="portal-date" data-portal-date>
        <input type="date" name="{{ $name }}" value="{{ $value }}" @if ($max) max="{{ $max }}" @endif @required($required)>
        <span class="portal-date-face" aria-hidden="true" hidden>
            <span data-portal-date-value>Pilih tanggal</span>
            <span class="portal-date-icon"></span>
        </span>
    </span>
</label>

@pushOnce('scripts', 'portal-fields')
    <script defer src="{{ asset('aai/portal-fields.js') }}"></script>
@endPushOnce
