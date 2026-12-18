<div class="span2 stack" data-cms-addresses>
    <p class="intro">Isi satu kolom untuk setiap alamat tambahan. Gunakan baris baru untuk memisahkan detail alamat.</p>
    <input type="hidden" name="copy[additional_addresses][]" value="">
    <div class="stack" data-address-list>
        @foreach (array_filter((array) $addresses, fn ($address) => is_string($address) && filled($address)) as $address)
            <div class="stack small-gap" data-address-row>
                <label class="field">Alamat tambahan
                    <textarea name="copy[additional_addresses][]" rows="3" maxlength="6000">{{ $address }}</textarea>
                </label>
                <div><button type="button" class="btn btn-line small" data-remove-address hidden>Hapus alamat</button></div>
            </div>
        @endforeach
    </div>
    <div><button type="button" class="btn btn-line" data-add-address hidden>Tambah alamat</button></div>
    <template data-address-template>
        <div class="stack small-gap" data-address-row>
            <label class="field">Alamat tambahan
                <textarea name="copy[additional_addresses][]" rows="3" maxlength="6000"></textarea>
            </label>
            <div><button type="button" class="btn btn-line small" data-remove-address>Hapus alamat</button></div>
        </div>
    </template>
</div>
