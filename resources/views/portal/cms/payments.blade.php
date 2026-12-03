@extends('layouts.staff')
@section('title', 'Pembayaran keanggotaan | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Pembayaran keanggotaan'])
@include('portal.cms.tabs')
@include('partials.feedback')
<form class="panel stack" method="post" action="{{ route('staff.cms.payments.update') }}">
    @csrf
    @method('PUT')
    <div class="field">
        <label for="payment-instructions">Instruksi pembayaran iuran</label>
        <textarea id="payment-instructions" name="instructions" rows="7" maxlength="6000"
            aria-describedby="payment-instructions-hint">{{ old('instructions', $instructions) }}</textarea>
        <small id="payment-instructions-hint">Cantumkan nominal, bank, nomor rekening, dan nama pemilik. Teks ini tampil di bagian Iuran anggota.</small>
    </div>
    <div class="actions"><button class="btn btn-dark" type="submit">Simpan instruksi</button></div>
</form>
@endsection
