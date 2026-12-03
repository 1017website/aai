<div class="field" data-city-picker>
    <label for="branch-city">Kota atau kabupaten cabang</label>
    <select id="branch-city" name="city" required>
        <option value="">Pilih kota atau kabupaten</option>
        @foreach ($cities as $city)
            <option value="{{ $city }}" @selected($city === $selectedCity)>{{ $city }}</option>
        @endforeach
    </select>
    <div class="city-picker" data-city-search hidden>
        <input id="branch-city-search" type="text" role="combobox" aria-autocomplete="list"
            aria-controls="branch-city-results" aria-expanded="false" autocomplete="off"
            placeholder="Cari kota atau kabupaten">
        <ul id="branch-city-results" class="city-picker-results" role="listbox" aria-label="Kota atau kabupaten" hidden></ul>
        <p class="city-picker-empty" role="status" hidden>Kota atau kabupaten tidak ditemukan.</p>
    </div>
</div>

@pushOnce('scripts')
    <script defer src="{{ asset('aai/city-picker.js') }}"></script>
@endPushOnce
