@extends('layouts.staff')
@section('title', 'Master User | AAI')
@section('content')
@include('partials.staff-heading', ['title' => 'Master User'])
@include('partials.feedback')

<form class="panel stack" method="post" action="{{ route('staff.users.store') }}">
    @csrf
    <h2>Buat akun admin</h2>
    <div class="form-grid">
        <label class="field">Nama lengkap<input name="name" value="{{ old('name') }}" maxlength="150" required></label>
        <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" maxlength="100" required></label>
        <label class="field">Kata sandi
            <input type="password" name="password" minlength="12" autocomplete="new-password" aria-describedby="admin-password-help" required>
            <small id="admin-password-help">Minimal 12 karakter.</small>
        </label>
        <label class="field">Ulangi kata sandi
            <input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required>
        </label>
    </div>
    <div class="actions"><button class="btn btn-dark" type="submit">Buat admin</button></div>
</form>

<section class="panel stack staff-admin-list" aria-labelledby="admin-list-title">
    <h2 id="admin-list-title">Daftar admin</h2>
    @if ($admins->isEmpty())
        <p class="staff-empty">Belum ada akun admin.</p>
    @else
        <div class="tablebox" role="region" aria-labelledby="admin-list-title" tabindex="0">
            <table>
                <thead><tr><th scope="col">Nama</th><th scope="col">Email</th></tr></thead>
                <tbody>
                    @foreach ($admins as $admin)
                        <tr><td>{{ $admin->name }}</td><td>{{ $admin->email }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $admins])
    @endif
</section>
@endsection
