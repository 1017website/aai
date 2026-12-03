<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Services\SiteAnnouncement;
use App\Services\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SitePopupController extends Controller
{
    public function edit(SiteAnnouncement $popup)
    {
        $settings = $popup->settings();
        $articles = Publication::where('is_published', true)->latest('id')->get(['id', 'title']);

        return view('portal.cms.popup', compact('settings', 'articles'));
    }

    public function update(Request $request, SiteContent $content, SiteAnnouncement $popup)
    {
        $request->mergeIfMissing([
            'article_ids' => $request->filled('article_id') ? [$request->input('article_id')] : [],
        ]);

        $data = $request->validate([
            'heading' => ['required', 'string', 'max:80'],
            'location' => ['required', Rule::in(['home', 'public'])],
            'news_enabled' => ['required', 'boolean'],
            'article_ids' => [Rule::requiredIf($request->boolean('news_enabled')), 'array'],
            'article_ids.*' => ['required', 'integer', 'distinct',
                Rule::exists('publications', 'id')->where('is_published', true)->whereNull('deleted_at')],
            'featured_article_id' => ['nullable', 'integer', 'in_array:article_ids.*'],
            'live_enabled' => ['required', 'boolean'],
            'live_is_broadcast' => ['sometimes', 'boolean'],
            'live_autoplay' => ['sometimes', 'boolean'],
            'live_title' => ['nullable', Rule::requiredIf($request->boolean('live_enabled')), 'string', 'max:120'],
            'live_description' => ['nullable', 'string', 'max:400'],
            'youtube_url' => ['nullable', Rule::requiredIf($request->boolean('live_enabled')), 'string', 'max:500'],
        ], [
            'article_ids.required' => 'Pilih minimal satu artikel terbit untuk popup berita.',
            'article_ids.*.exists' => 'Artikel pilihan harus masih terbit.',
            'featured_article_id.in_array' => 'Centang artikel utama di daftar artikel yang ditampilkan.',
            'live_title.required' => 'Masukkan judul video.',
            'youtube_url.required' => 'Masukkan tautan video.',
        ]);

        $url = $data['youtube_url'] ?? '';
        $data['video_id'] = SiteAnnouncement::videoId($url);
        $data['media_url'] = SiteAnnouncement::isDirectVideoUrl($url) ? $url : null;
        if ($url !== '' && ! $data['video_id'] && ! $data['media_url']) {
            throw ValidationException::withMessages(['youtube_url' => 'Gunakan tautan HTTPS ke video YouTube atau langsung ke file MP4 atau WebM.']);
        }
        unset($data['youtube_url']);
        $settings = $popup->settings();
        $data['live_autoplay'] ??= $settings['live_autoplay'];
        $data['live_is_broadcast'] ??= $settings['live_is_broadcast'];
        $content->store('popup', $data);

        return to_route('staff.cms.popup')->with('status', 'Pengaturan popup disimpan.');
    }

    public function preview(SiteAnnouncement $popup)
    {
        return view('portal.cms.popup-preview', ['announcement' => $popup->visible(preview: true)]);
    }
}
