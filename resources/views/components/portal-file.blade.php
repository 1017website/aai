@props(['name', 'label', 'accept', 'formats', 'required' => false])

<div class="field" data-portal-file>
    <label id="{{ $name }}-label" for="{{ $name }}">{{ $label }}</label>
    <div class="portal-file">
        <input id="{{ $name }}" type="file" name="{{ $name }}" accept="{{ $accept }}"
            aria-labelledby="{{ $name }}-label" aria-describedby="{{ $name }}-formats" @required($required)>
        <label class="portal-file-face" for="{{ $name }}" aria-hidden="true" hidden>
            <span class="portal-file-action">Pilih berkas</span>
            <span class="portal-file-name" data-portal-file-name>Belum ada berkas</span>
        </label>
    </div>
    <span id="{{ $name }}-formats" class="portal-file-formats">{{ $formats }}</span>
</div>

@pushOnce('scripts', 'portal-fields')
    <script defer src="{{ asset('aai/portal-fields.js') }}"></script>
@endPushOnce
