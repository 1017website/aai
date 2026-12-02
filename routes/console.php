<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('aai:staff', function () {
    $data = [
        'name' => $this->ask('Nama petugas'),
        'email' => mb_strtolower(trim((string) $this->ask('Email petugas'))),
        'password' => $this->secret('Kata sandi (minimal 12 karakter)'),
    ];
    $validator = Validator::make($data, [
        'name' => ['required', 'string', 'max:150'],
        'email' => ['required', 'email', 'max:100', 'unique:users,email'],
        'password' => ['required', Password::min(12)],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    $user = new User($validator->validated());
    $user->staff = true;
    $user->email_verified_at = now();
    $user->save();
    $this->info('Akun sekretariat dibuat.');

    return 0;
})->purpose('Buat akun sekretariat tanpa akun atau kata sandi bawaan');
