@extends('layouts.staff')
@section('title', 'Edit '.$definition['label'].' | AAI')
@if ($page === 'kontak')
    @push('scripts')
        <script defer src="{{ asset('aai/cms-addresses.js') }}"></script>
    @endpush
@endif
@section('content')
@include('partials.staff-heading', ['title' => 'Edit '.$definition['label']])
@include('portal.cms.tabs')
@include('partials.feedback')
<form method="post" enctype="multipart/form-data" action="{{ route('staff.cms.pages.update', $page) }}" class="stack">
    @csrf
    @method('PUT')
    @foreach (collect($definition['fields'])->groupBy('group', true) as $group => $fields)
        <details class="panel cms-fields" @if ($loop->first || $fields->keys()->contains(fn ($key) => $errors->hasAny(['copy.'.$key, 'copy.'.$key.'.*', 'uploads.'.$key]))) open @endif>
            <summary>{{ $group }}</summary>
            <div class="form-grid">
                @foreach ($fields as $key => $field)
                    @php($value = old('copy.'.$key, $values[$key]))
                    @if ($field['type'] === 'image')
                        <div class="cms-image-field span2">
                            <img src="{{ app(\App\Services\SiteContent::class)->image($values[$key]) }}" alt="Gambar saat ini" width="136" height="88">
                            <div>
                                <x-searchable-select :id="'page-image-'.$key" :name="'copy['.$key.']'" :label="$field['label']">
                                    <option value="keep">Gunakan gambar saat ini</option>
                                    @foreach (\App\Services\SiteContent::IMAGES as $filename => $label)
                                        <option value="{{ $filename }}" @selected(old('copy.'.$key) === $filename)>{{ $label }}</option>
                                    @endforeach
                                </x-searchable-select>
                                <label class="field">Atau unggah gambar baru<input type="file" name="uploads[{{ $key }}]" accept="image/jpeg,image/png,image/webp"></label>
                            </div>
                        </div>
                    @elseif ($field['type'] === 'address_list')
                        @include('portal.cms.addresses', ['addresses' => $value])
                    @elseif ($field['type'] === 'textarea')
                        <label class="field span2">{{ $field['label'] }}<textarea name="copy[{{ $key }}]" rows="3" maxlength="6000" required>{{ $value }}</textarea></label>
                    @else
                        <label class="field {{ in_array($field['type'], ['url', 'link'], true) ? 'span2' : '' }}">{{ $field['label'] }}
                            <input name="copy[{{ $key }}]" type="{{ match ($field['type']) { 'phone' => 'tel', 'link' => 'text', default => $field['type'] } }}" value="{{ $value }}" required>
                        </label>
                    @endif
                @endforeach
            </div>
        </details>
    @endforeach
    <div class="actions cms-save">
        <button class="btn btn-dark" type="submit">Simpan dan tayangkan</button>
        <a class="btn btn-line" href="{{ route($page === 'tampilan-umum' ? 'beranda' : $page) }}" target="_blank" rel="noopener">Lihat halaman publik</a>
    </div>
</form>
@if ($programs->isNotEmpty())
    <section class="panel cms-programs">
        <h2>Angkatan PPA</h2>
        <ul>
            @foreach ($programs as $program)
                <li><span>{{ $program->ppa_title }} · {{ $program->ppa_city }}, {{ $program->ppa_year }}</span><a class="textlink" href="{{ route('staff.cms.programs.edit', $program->ppa_id) }}">Edit angkatan</a></li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
