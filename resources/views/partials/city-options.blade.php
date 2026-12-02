<option value="">Pilih kota atau kabupaten</option>
@foreach ($cities as $city)
    <option value="{{ $city }}" @selected($city === $selectedCity)>{{ $city }}</option>
@endforeach
