<?php

namespace App\Services;

use App\Models\Publication;
use App\Models\SiteContentEntry;

class SiteAnnouncement
{
    public function settings(): array
    {
        $settings = array_replace([
            'heading' => 'Informasi AAI',
            'location' => 'home',
            'news_enabled' => false,
            'article_id' => null,
            'featured_article_id' => null,
            'live_enabled' => false,
            'live_is_broadcast' => false,
            'live_autoplay' => true,
            'live_title' => null,
            'live_description' => null,
            'video_id' => null,
            'media_url' => null,
        ], SiteContentEntry::find('popup')?->data ?? []);

        $settings['article_ids'] ??= $settings['article_id'] ? [$settings['article_id']] : [];

        return $settings;
    }

    public function visible(bool $home = false, bool $preview = false): ?array
    {
        $settings = $this->settings();
        if (! $preview && ! $home && $settings['location'] === 'home') {
            return null;
        }

        $featuredId = $settings['featured_article_id'];
        $news = $settings['news_enabled'] && $settings['article_ids']
            ? Publication::where('is_published', true)->whereIn('id', $settings['article_ids'])
                ->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$featuredId])
                ->latest('id')->get()
                ->map(fn (Publication $article) => $article->story() + ['featured' => (string) $article->id === (string) $featuredId])
                ->all()
            : [];
        $mediaUrl = $settings['media_url'];
        $videoId = $settings['video_id'];
        $hasVideo = $settings['live_enabled'] && ($mediaUrl || $videoId);
        if (! $news && ! $hasVideo) {
            return null;
        }

        $title = trim($settings['live_title'] ?? '');
        if (in_array(strtolower($title), ['live', 'youtube live', 'siaran langsung'], true)) {
            $title = '';
        }
        $playerOptions = ['playsinline' => 1];
        if ($settings['live_autoplay']) {
            $playerOptions += ['autoplay' => 1, 'mute' => 1];
        }
        $broadcast = $hasVideo ? [
            'id' => $mediaUrl ? hash('sha256', $mediaUrl) : $videoId,
            'is_live' => $settings['live_is_broadcast'],
            'title' => $title,
            'description' => $settings['live_description'],
            'media_url' => $mediaUrl,
            'autoplay' => $settings['live_autoplay'],
            'embed' => $mediaUrl ? null : 'https://www.youtube-nocookie.com/embed/'.$videoId.'?'.http_build_query($playerOptions),
        ] : null;

        return [
            'heading' => $settings['heading'],
            'news' => $news,
            'broadcast' => $broadcast,
            'key' => hash('sha256', json_encode([$settings['heading'], $news], JSON_THROW_ON_ERROR)),
        ];
    }

    public static function isDirectVideoUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        return strtolower($parts['scheme'] ?? '') === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && preg_match('/\.(?:mp4|webm)$/iD', $parts['path'] ?? '') === 1;
    }

    public static function videoId(string $url): ?string
    {
        $parts = parse_url($url);
        if (! $parts || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port'])) {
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
