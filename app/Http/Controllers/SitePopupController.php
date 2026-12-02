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
        $data = $request->validate([
            'heading' => ['required', 'string', 'max:80'],
            'location' => ['required', Rule::in(['home', 'public'])],
            'news_enabled' => ['required', 'boolean'],
            'article_id' => ['nullable', Rule::requiredIf($request->boolean('news_enabled')), 'integer',
                Rule::exists('publications', 'id')->where('is_published', true)->whereNull('deleted_at')],
            'live_enabled' => ['required', 'boolean'],
            'live_autoplay' => ['sometimes', 'boolean'],
            'live_title' => ['nullable', Rule::requiredIf($request->boolean('live_enabled')), 'string', 'max:120'],
            'live_description' => ['nullable', 'string', 'max:400'],
            'youtube_url' => ['nullable', Rule::requiredIf($request->boolean('live_enabled')), 'string', 'max:500'],
        ], [
            'article_id.required' => 'Pilih artikel terbit untuk popup berita.',
            'article_id.exists' => 'Artikel pilihan harus masih terbit.',
            'live_title.required' => 'Masukkan judul siaran.',
            'youtube_url.required' => 'Masukkan tautan video siaran YouTube.',
        ]);

        $url = $data['youtube_url'] ?? '';
        $data['video_id'] = $url !== '' ? SiteAnnouncement::videoId($url) : null;
        if ($url !== '' && ! $data['video_id']) {
            throw ValidationException::withMessages(['youtube_url' => 'Gunakan tautan HTTPS langsung ke video YouTube, seperti tautan /live/ atau /watch.']);
        }
        $data['live_autoplay'] ??= $popup->settings()['live_autoplay'];
        unset($data['youtube_url']);
        $content->store('popup', $data);

        return to_route('staff.cms.popup')->with('status', 'Pengaturan popup disimpan.');
    }

    public function preview(SiteAnnouncement $popup)
    {
        return view('portal.cms.popup-preview', ['announcement' => $popup->visible(preview: true)]);
    }
}
