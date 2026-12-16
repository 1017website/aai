<?php

namespace App\Services;

use App\Mail\AccountEmail;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class LegacyActivation
{
    public function email(object $record): ?string
    {
        $email = mb_strtolower(trim((string) $record->user_email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public function send(object $record): void
    {
        $email = $this->email($record);
        if (! $email) {
            throw ValidationException::withMessages(['activation' => 'Simpan alamat email yang valid sebelum mengirim tautan.']);
        }
        if (Membership::withTrashed()->where('legacy_id', $record->ID)->exists()
            || User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['activation' => 'Arsip atau alamat email ini sudah terhubung ke akun portal.']);
        }

        $emailHash = $this->emailHash($email);
        $key = 'aai-activation:'.$record->ID.':'.$emailHash;
        if (! Cache::add($key, true, 300)) {
            throw ValidationException::withMessages(['activation' => 'Tautan baru saja diminta. Tunggu hingga 5 menit sebelum mengirim ulang.']);
        }

        $sent = null;
        try {
            $url = URL::temporarySignedRoute('activation.edit', now()->addMinutes(30), [
                'legacyId' => $record->ID,
                'emailHash' => $emailHash,
            ]);
            $sent = Mail::to($email)->send(AccountEmail::activation($url));
        } catch (TransportExceptionInterface $error) {
            report($error);
        } finally {
            if (! $sent) {
                Cache::forget($key);
            }
        }

        if (! $sent) {
            throw ValidationException::withMessages(['activation' => 'Email belum terkirim. Silakan coba lagi.']);
        }
    }

    public function emailHash(string $email): string
    {
        return hash_hmac('sha256', $email, config('app.key'));
    }
}
