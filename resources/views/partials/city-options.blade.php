<x-searchable-select id="branch-city" name="city" label="Kota atau kabupaten cabang" placeholder="Cari kota atau kabupaten" required>
    <option value="">Pilih kota atau kabupaten</option>
    @foreach ($cities as $city)
        <option value="{{ $city }}" @selected($city === $selectedCity)>{{ $city }}</option>
    @endforeach
</x-searchable-select>
