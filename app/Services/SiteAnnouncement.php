<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\SiteContentEntry;

class SiteAnnouncement
{
    public function settings(): array
    {
        return array_replace([
            'heading' => 'Informasi AAI',
            'location' => 'home',
            'news_enabled' => false,
            'article_id' => null,
            'live_enabled' => false,
            'live_autoplay' => true,
            'live_title' => null,
            'live_description' => null,
            'video_id' => null,
        ], SiteContentEntry::find('popup')?->data ?? []);
    }

    public function visible(bool $home = false, bool $preview = false): ?array
    {
        $settings = $this->settings();
        if (! $preview && ! $home && $settings['location'] === 'home') {
            return null;
        }

        $article = $settings['news_enabled'] && $settings['article_id']
            ? Publication::where('is_published', true)->find($settings['article_id']) : null;
        $live = $settings['live_enabled'] && $settings['video_id'];
        if (! $article && ! $live) {
            return null;
        }

        $news = $article?->story();
        $playerOptions = ['playsinline' => 1];
        if ($settings['live_autoplay']) {
            $playerOptions += ['autoplay' => 1, 'mute' => 1];
        }
        $broadcast = $live ? [
            'id' => $settings['video_id'],
            'title' => $settings['live_title'],
            'description' => $settings['live_description'],
            'embed' => 'https://www.youtube-nocookie.com/embed/'.$settings['video_id'].'?'.http_build_query($playerOptions),
            'watch' => 'https://www.youtube.com/watch?v='.$settings['video_id'],
        ] : null;

        return [
            'heading' => $settings['heading'],
            'news' => $news,
            'broadcast' => $broadcast,
            'key' => hash('sha256', json_encode([$settings['heading'], $news], JSON_THROW_ON_ERROR)),
        ];
    }

    public static function videoId(string $url): ?string
    {
        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = trim($parts['path'] ?? '', '/');
        $id = null;
        if ($host === 'youtu.be') {
            $id = $path;
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com'], true)) {
            if ($path === 'watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } elseif (preg_match('~^(?:live|embed)/([^/]+)$~D', $path, $match)) {
                $id = $match[1];
            }
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) ? $id : null;
    }
}
