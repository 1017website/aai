@extends('layouts.staff')
@section('title', 'Iuran anggota | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Iuran', 'description' => 'Periksa bukti pembayaran dan perpanjangan keanggotaan.'])
@include('partials.feedback')
<section class="panel staff-panel">
    <form class="tabletools staff-filters staff-dues-filters" method="get" action="{{ route('staff.dues') }}">
        <label class="field">Nama, NIA, atau kota<input type="search" name="q" maxlength="100" value="{{ $query }}"></label>
        <label class="field">Status pembayaran
            <select id="payment-status" name="status">
                <option value="" @selected($status === '')>Semua status</option>
                @foreach (config('aai.payments') as $key => $label)<option value="{{ $key }}" @selected($key === $status)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <button class="btn btn-dark" type="submit">Terapkan</button>
        @if ($query || $status !== 'pending')<a class="btn btn-line" href="{{ route('staff.dues') }}">Atur ulang</a>@endif
    </form>
    @if ($payments->isEmpty())
        <p class="staff-empty"><strong>{{ $status === 'pending' && $query === '' ? 'Tidak ada bukti iuran yang menunggu.' : 'Tidak ada pembayaran yang sesuai.' }}</strong></p>
    @else
        <div class="tablebox staff-dues-list" tabindex="0" aria-label="Daftar iuran" role="region">
            <table role="table">
                <thead role="rowgroup"><tr role="row">
                    <th scope="col" role="columnheader" id="dues-member">Anggota</th>
                    <th scope="col" role="columnheader" id="dues-date">Dikirim</th>
                    <th scope="col" role="columnheader" id="dues-status">Status</th>
                    <th scope="col" role="columnheader" id="dues-actions">Tindakan</th>
                </tr></thead>
                <tbody role="rowgroup">
                    @foreach ($payments as $payment)
                        <tr role="row">
                            <td role="cell" headers="dues-member"><strong>{{ $payment->membership->user->name }}</strong></td>
                            <td role="cell" headers="dues-date"><span class="staff-dues-date-label" aria-hidden="true">Dikirim </span>{{ $payment->created_at->format('d/m/Y') }}</td>
                            <td role="cell" headers="dues-status">{{ config('aai.payments.'.$payment->status) }}</td>
                            <td role="cell" headers="dues-actions"><div class="staff-row-actions">
                                <a class="textlink" href="{{ route('payment.proof', $payment) }}" data-document-preview>Lihat bukti</a>
                                <a class="textlink" href="{{ route('staff.show', ['member' => $payment->membership, 'dari' => 'iuran']) }}#iuran-{{ $payment->id }}">Periksa</a>
                                @if ($payment->membership->stage === 'verified' && ! $payment->registration_payment)
                                    <a class="textlink" href="{{ route('staff.show', ['member' => $payment->membership, 'dari' => 'iuran']) }}#masa-berlaku">Perpanjang</a>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $payments])
    @endif
</section>
@endsection
