@extends('layouts.staff')
@section('title', 'Pengajuan anggota | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Pengajuan', 'description' => 'Tinjau pendaftaran dan pengajuan penerbitan kartu anggota.'])
@include('partials.feedback')
<section class="panel staff-panel">
    <form class="tabletools staff-filters" method="get" action="{{ route('staff.applications') }}">
        <label class="field">Nama, NIA, atau kota<input type="search" name="q" maxlength="100" value="{{ $query }}"></label>
        <x-searchable-select id="application-stage" name="stage" label="Status pengajuan" placeholder="Cari status">
            <option value="">Semua status</option>
            @foreach (config('aai.stages') as $key => $label)<option value="{{ $key }}" @selected($key === $stage)>{{ $label }}</option>@endforeach
        </x-searchable-select>
        <button class="btn btn-dark" type="submit">Terapkan</button>
        @if ($stage || $query)<a class="btn btn-line" href="{{ route('staff.applications') }}">Atur ulang</a>@endif
    </form>
    @if ($members->isEmpty())
        <p class="staff-empty"><strong>Tidak ada pengajuan yang sesuai.</strong></p>
    @else
        <div class="tablebox" tabindex="0" aria-label="Daftar pengajuan" role="region">
            <table><thead><tr><th scope="col">Nama</th><th scope="col">Kota</th><th scope="col">Status pengajuan</th><th scope="col">Iuran</th><th scope="col">Tindakan</th></tr></thead><tbody>
                @foreach ($members as $member)
                    <tr>
                        <td><strong>{{ $member->user->name }}</strong><small>{{ $member->nia ?: '#'.$member->id }}</small></td>
                        <td>{{ $member->city ?: '—' }}</td>
                        <td>{{ config('aai.stages.'.$member->stage) }}</td>
                        <td>{{ $member->latestPayment ? config('aai.payments.'.$member->latestPayment->status) : 'Belum ada bukti' }}</td>
                        <td><a class="textlink" href="{{ route('staff.show', $member) }}">Periksa</a></td>
                    </tr>
                @endforeach
            </tbody></table>
        </div>
        @include('partials.pager', ['items' => $members])
    @endif
</section>
@endsection
