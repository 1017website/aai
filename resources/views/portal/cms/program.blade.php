@extends('layouts.staff')
@section('title', 'Edit angkatan PPA | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Edit angkatan PPA'])
@include('portal.cms.tabs')
@include('partials.feedback')
<form method="post" action="{{ route('staff.cms.programs.update', $program->ppa_id) }}" class="panel stack">
    @csrf
    @method('PUT')
    <div class="form-grid">
        @foreach (\App\Services\SiteContent::PROGRAM_FIELDS as $field => [$label, $limit])
            @if ($field === 'ppa_description')
                <label class="field span2">{{ $label }}<textarea name="{{ $field }}" maxlength="{{ $limit }}" rows="5" required>{{ old($field, $program->$field) }}</textarea></label>
            @else
                <label class="field">{{ $label }}<input name="{{ $field }}" value="{{ old($field, $program->$field) }}" maxlength="{{ $limit }}" required></label>
            @endif
        @endforeach
    </div>
    <div class="actions"><button class="btn btn-dark" type="submit">Simpan dan tayangkan</button><a class="btn btn-line" href="{{ route('staff.cms.pages.edit', 'pendidikan') }}">Kembali</a></div>
</form>
@endsection
