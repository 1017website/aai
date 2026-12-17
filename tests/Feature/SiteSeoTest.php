<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\SiteContentEntry;
use App\Services\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_have_canonical_and_share_metadata_from_cms_content(): void
    {
        config(['app.url' => 'https://aai.id', 'aai_site.indexable' => true]);
        SiteContentEntry::create(['key' => 'page:beranda', 'data' => [
            'browser_title' => 'Profil "AAI" & layanan',
            'meta_description' => 'Informasi organisasi & keanggotaan.',
        ]]);

        $this->get('http://www.aai.id/?utm_source=tes')->assertOk()
            ->assertSee('<link rel="canonical" href="https://aai.id/">', false)
            ->assertSee('<title>Profil &quot;AAI&quot; &amp; layanan</title>', false)
            ->assertSee('<meta name="description" content="Informasi organisasi &amp; keanggotaan.">', false)
            ->assertSee('<meta property="og:title" content="Profil &quot;AAI&quot; &amp; layanan">', false)
            ->assertSee('<meta property="og:image" content="https://aai.id/aai/assets/hero.webp">', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertDontSee('name="robots"', false);

        $this->get('/publikasi?kategori=Berita&utm_source=tes')->assertOk()
            ->assertSee('<link rel="canonical" href="https://aai.id/publikasi">', false)
            ->assertSee('Baca berita AAI, agenda organisasi');
        $this->get('/kontak')->assertOk()->assertSee('Temukan alamat kantor, telepon, dan email');
        $this->get('/publikasi/tidak-ada')->assertNotFound()
            ->assertSee('content="noindex, follow"', false)->assertDontSee('rel="canonical"', false);
    }

    public function test_sitemap_and_robots_only_advertise_public_canonical_urls(): void
    {
        config(['app.url' => 'https://aai.id', 'aai_site.indexable' => true]);
        $attributes = ['title' => 'Artikel Uji SEO', 'category' => 'Berita', 'summary' => 'Ringkasan uji.', 'body' => 'Isi artikel.', 'image' => 'desk'];
        $published = Publication::create($attributes + ['slug' => 'contoh-terbit', 'is_published' => true]);
        Publication::create($attributes + ['slug' => 'contoh-draf', 'is_published' => false]);
        Publication::create($attributes + ['slug' => 'contoh-dihapus', 'is_published' => true])->delete();

        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: https://aai.id/sitemap.xml');
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('https://aai.id/publikasi/contoh-terbit')
            ->assertDontSee('contoh-draf')->assertDontSee('contoh-dihapus')->assertDontSee('/portal')->assertDontSee('/sekretariat');
        $xml = simplexml_load_string($response->getContent());
        $this->assertSame('urlset', $xml->getName());
        $this->assertSame('https://aai.id/', (string) $xml->url[0]->loc);
        $this->assertSame($published->updated_at->toAtomString(), (string) $xml->url[count($xml->url) - 1]->lastmod);

        $this->get('/publikasi/contoh-terbit?utm_source=tes')->assertOk()
            ->assertSee('<link rel="canonical" href="https://aai.id/publikasi/contoh-terbit">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:image" content="https://aai.id/aai/assets/desk.webp">', false)
            ->assertSee('"headline":"Artikel Uji SEO"', false);
        $this->get('/portal')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('name="robots"', false)->assertDontSee('rel="canonical"', false);

        config(['aai_site.indexable' => false]);
        $this->get('/')->assertOk()->assertSee('content="noindex, follow"', false);
        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap:');
    }

    public function test_legacy_default_description_changes_without_overwriting_custom_cms_content(): void
    {
        $oldDefault = 'Kenali Asosiasi Advokat Indonesia Officium Nobile. Jelajahi organisasi, pendidikan profesi, dan layanan keanggotaan AAI.';
        SiteContentEntry::create(['key' => 'page:organisasi', 'data' => [
            'meta_description' => $oldDefault, 'browser_title' => 'Judul organisasi khusus',
        ]]);
        SiteContentEntry::create(['key' => 'page:kontak', 'data' => ['meta_description' => 'Deskripsi kontak khusus.']]);

        $migration = require database_path('migrations/2026_12_06_000001_refresh_default_search_descriptions.php');
        $migration->up();

        $content = app(SiteContent::class);
        $this->assertStringContainsString('Kenali sejarah, visi, dan kepengurusan', $content->page('organisasi')['meta_description']);
        $this->assertSame('Judul organisasi khusus', $content->page('organisasi')['browser_title']);
        $this->assertSame('Deskripsi kontak khusus.', $content->page('kontak')['meta_description']);
    }

    public function test_stored_site_and_publication_copy_use_the_updated_aai_name(): void
    {
        SiteContentEntry::create(['key' => 'page:tampilan-umum', 'data' => [
            'brand_line' => 'Oficium Nobile', 'brand_name' => 'Asosiasi Advokat Indonesia Officium Nobile',
            'help' => 'Bantuan Anggota',
        ]]);
        SiteContentEntry::create(['key' => 'page:beranda', 'data' => ['browser_title' => 'Beranda | AAI Officium Nobile']]);
        $article = Publication::create([
            'slug' => 'kabar-aai', 'title' => 'Kabar AAI OFFICIUM NOBILE', 'category' => 'Berita',
            'image' => 'desk', 'summary' => 'Kegiatan AAI Officium Nobile.',
            'body' => 'Isi artikel.', 'sections' => [['Judul', 'Berita Asosiasi Advokat Indonesia Officium Nobile.']],
            'is_published' => true,
        ]);

        $migration = require database_path('migrations/2026_12_18_000000_refresh_aai_branding.php');
        $migration->up();

        $this->get(route('beranda'))->assertOk()
            ->assertSee('<title>Beranda | AAI</title>', false)->assertSee('Bantuan Anggota')
            ->assertDontSee('Officium Nobile')->assertDontSee('Oficium Nobile');
        $this->get(route('baca', $article->slug))->assertOk()
            ->assertSee('Berita Asosiasi Advokat Indonesia.')->assertDontSee('Officium Nobile');
    }
}
