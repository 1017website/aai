<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Services\LegacyAai;
use App\Services\SiteContent;
use App\Services\SiteSeo;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class SiteController extends Controller
{
    public function robots(SiteSeo $seo)
    {
        $content = "User-agent: *\nDisallow:\n";
        if (config('aai_site.indexable')) {
            $content .= 'Sitemap: '.$seo->url('site.sitemap')."\n";
        }

        return response($content)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(SiteSeo $seo)
    {
        return response()->view('seo.sitemap', [
            'seo' => $seo,
            'pages' => SiteSeo::PAGES,
            'articles' => Publication::where('is_published', true)->orderBy('id')->get(['slug', 'updated_at']),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function home()
    {
        return view('pages.beranda', ['articles' => $this->articles()->take(3), 'activePage' => 'beranda']);
    }

    public function education(LegacyAai $legacy, SiteContent $content)
    {
        return view('pages.pendidikan', ['programs' => $content->programs($legacy), 'activePage' => 'pendidikan']);
    }

    public function publications(Request $request)
    {
        $all = $this->articles();
        $category = $request->string('kategori', 'Semua')->toString();

        return view('pages.publikasi', [
            'articles' => $category === 'Semua' ? $all : $all->where('category', $category),
            'categories' => $all->pluck('category')->unique()->prepend('Semua'),
            'category' => $category,
            'activePage' => 'publikasi',
        ]);
    }

    public function article(string $slug)
    {
        $article = Publication::where('is_published', true)->where('slug', $slug)->firstOrFail()->story();

        return view('pages.baca', ['article' => $article, 'activePage' => 'publikasi']);
    }

    public function image(string $filename)
    {
        return $this->imageResponse('cms-images/'.$filename, 'public, max-age=86400');
    }

    public function publicationImage(Request $request, Publication $article, string $filename)
    {
        $user = $request->user();
        abort_unless($article->image === $filename && ($article->is_published || ($user?->staff && $user->hasVerifiedEmail())), 404);

        return $this->imageResponse(Publication::IMAGE_DIRECTORY.'/'.$filename, 'private, no-store');
    }

    private function imageResponse(string $file, string $cacheControl)
    {
        $path = Storage::disk('local')->path($file);
        abort_unless(is_file($path), 404);
        $mime = mime_content_type($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($path, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => $cacheControl]);
    }

    private function articles(): Collection
    {
        return Publication::where('is_published', true)->orderBy('is_starter')->latest('id')->get()->map->story();
    }
}
