<?php

return [
    'legacy_photos' => env('AAI_LEGACY_PHOTOS') ?: storage_path('app/private/member'),
    'cms_maintenance_enabled' => env('AAI_CMS_MAINTENANCE_ENABLED', false),
    'payment_instructions' => env('AAI_PAYMENT_INSTRUCTIONS'),
    'card_validity_years' => 5,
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
