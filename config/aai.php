<?php

return [
    'legacy_photos' => env('AAI_LEGACY_PHOTOS'),
    'payment_instructions' => env('AAI_PAYMENT_INSTRUCTIONS'),
    'stages' => [
        'screen' => 'Menunggu peninjauan awal',
        'profile' => 'Lengkapi profil',
        'review' => 'Menunggu verifikasi akhir',
        'revise' => 'Perlu perbaikan',
        'verified' => 'Terverifikasi',
        'declined' => 'Pendaftaran ditolak',
    ],
    'payments' => [
        'pending' => 'Sedang diperiksa',
        'paid' => 'Dikonfirmasi',
        'rejected' => 'Perlu diperbaiki',
    ],
];
