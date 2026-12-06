<?php

declare(strict_types=1);

return [
    'indexable' => (bool) env('AAI_SEO_INDEXABLE', true),
    'name' => 'Asosiasi Advokat Indonesia Officium Nobile',
    'title' => 'AAI Officium Nobile — Asosiasi Advokat Indonesia',
    'description' => 'Kenali Asosiasi Advokat Indonesia Officium Nobile. Jelajahi organisasi, pendidikan profesi, dan layanan keanggotaan AAI.',
    'navigation' => [
        'beranda' => 'Beranda', 'organisasi' => 'Organisasi',
        'keanggotaan' => 'Keanggotaan', 'pendidikan' => 'Pendidikan',
        'klinik' => 'Klinik Hukum', 'publikasi' => 'Publikasi', 'kontak' => 'Kontak',
    ],
];
