<?php

namespace App\Services;

class SiteSeo
{
    public const PAGES = [
        'beranda', 'organisasi', 'keanggotaan', 'pendidikan', 'klinik',
        'publikasi', 'kontak', 'bantuan', 'privasi',
    ];

    public function url(string $route, array $parameters = []): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameters, absolute: false);
    }

    public function mediaUrl(string $url): string
    {
        $requestRoot = rtrim(request()->root(), '/').'/';

        return str_starts_with($url, $requestRoot)
            ? rtrim(config('app.url'), '/').'/'.substr($url, strlen($requestRoot))
            : $url;
    }
}
