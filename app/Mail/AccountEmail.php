<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AccountEmail extends Mailable
{
    public function __construct(
        public readonly string $heading,
        public readonly string $intro,
        public readonly string $actionLabel,
        public readonly string $url,
        public readonly int $expiresIn,
        public readonly string $ignoreNotice,
    ) {}

    public static function activation(string $url): self
    {
        return new self(
            'Aktivasi akun anggota AAI',
            'Gunakan tautan ini untuk mengaktifkan akun anggota lama dan membuat kata sandi untuk Portal Anggota AAI.',
            'Aktifkan akun',
            $url,
            30,
            'Jika Anda tidak mengenali permintaan aktivasi ini, abaikan pesan ini.',
        );
    }

    public static function verification(string $url): self
    {
        return new self(
            'Verifikasi alamat email AAI',
            'Terima kasih sudah mendaftar sebagai calon anggota AAI. Verifikasi alamat email Anda untuk melihat status pendaftaran di portal.',
            'Verifikasi email',
            $url,
            (int) config('auth.verification.expire', 60),
            'Jika Anda tidak mendaftar, abaikan pesan ini.',
        );
    }

    public static function passwordReset(string $url): self
    {
        return new self(
            'Pemulihan kata sandi Portal Anggota AAI',
            'Kami menerima permintaan pemulihan kata sandi untuk akun Anda. Gunakan tautan di bawah untuk membuat kata sandi baru.',
            'Atur ulang kata sandi',
            $url,
            (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            'Jika Anda tidak meminta pemulihan kata sandi, abaikan pesan ini.',
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.account', text: 'mail.account-text');
    }
}
