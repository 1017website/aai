@extends('layouts.staff')
@section('title', 'Iuran anggota | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Iuran', 'description' => 'Periksa bukti pembayaran dan perpanjangan keanggotaan.'])
@include('partials.feedback')
<section class="panel staff-panel">
    <form class="tabletools staff-filters" method="get" action="{{ route('staff.dues') }}">
        <label class="field">Nama, NIA, atau kota<input type="search" name="q" maxlength="100" value="{{ $query }}"></label>
        <x-searchable-select id="payment-status" name="status" label="Status pembayaran" placeholder="Cari status">
            <option value="">Semua status</option>
            @foreach (config('aai.payments') as $key => $label)<option value="{{ $key }}" @selected($key === $status)>{{ $label }}</option>@endforeach
        </x-searchable-select>
        <button class="btn btn-dark" type="submit">Terapkan</button>
        @if ($query || $status !== 'pending')<a class="btn btn-line" href="{{ route('staff.dues') }}">Atur ulang</a>@endif
    </form>
    @if ($payments->isEmpty())
        <p class="staff-empty"><strong>{{ $status === 'pending' && $query === '' ? 'Tidak ada bukti iuran yang menunggu.' : 'Tidak ada pembayaran yang sesuai.' }}</strong></p>
    @else
        <div class="tablebox" tabindex="0" aria-label="Daftar iuran" role="region">
            <table><thead><tr><th scope="col">Anggota</th><th scope="col">Dikirim</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead><tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td><strong>{{ $payment->membership->user->name }}</strong></td>
                        <td>{{ $payment->created_at->format('d/m/Y') }}</td>
                        <td>{{ config('aai.payments.'.$payment->status) }}</td>
                        <td><div class="staff-row-actions">
                            <a class="textlink" href="{{ route('payment.proof', $payment) }}" data-document-preview>Lihat bukti</a>
                            <a class="textlink" href="{{ route('staff.show', ['member' => $payment->membership, 'dari' => 'iuran']) }}#iuran-{{ $payment->id }}">Periksa</a>
                        </div></td>
                    </tr>
                @endforeach
            </tbody></table>
        </div>
        @include('partials.pager', ['items' => $payments])
    @endif
</section>
@endsection
