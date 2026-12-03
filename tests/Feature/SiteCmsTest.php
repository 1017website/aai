<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\User;
use App\Services\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SiteCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_edit_the_public_pages_and_primary_navigation(): void
    {
        $admin = User::factory()->create(['staff' => true]);
        $member = User::factory()->create();
        $settings = app(SiteContent::class);
        $copy = $settings->page('beranda');
        $copy['bagian_utama_1'] = 'keep';
        $copy['browser_title'] = 'Situs AAI untuk Pengujian';
        $copy['meta_description'] = 'Deskripsi halaman uji';
        foreach ($settings->pages()['beranda']['fields'] as $key => $field) {
            if ($field['label'] === 'Judul utama') {
                $copy[$key] = 'Beranda <uji>';
            }
        }

        $this->actingAs($member)->get(route('staff.cms.index'))->assertForbidden();
        $this->put(route('staff.cms.pages.update', 'beranda'), ['copy' => $copy])->assertForbidden();
        $this->actingAs($admin)->get(route('staff.cms.index'))->assertOk()->assertSee('Tampilan umum')->assertSee('Popup');
        $this->put(route('staff.cms.pages.update', 'beranda'), [
            'copy' => array_replace($copy, ['profil_organisasi_15' => '//example.test']),
        ])->assertSessionHasErrors('copy.profil_organisasi_15');
        $this->put(route('staff.cms.pages.update', 'beranda'), ['copy' => $copy])->assertSessionHasNoErrors();
        $this->get(route('beranda'))->assertOk()->assertSee('Situs AAI untuk Pengujian')
            ->assertSee('Deskripsi halaman uji')->assertSee('Beranda <uji>')->assertDontSee('Beranda <uji>', false)
            ->assertSee('mailto:info@aai.id')->assertSee('href="/organisasi#kepengurusan-pusat"', false);

        $menu = $settings->menu();
        $menu['organisasi']['label'] = 'Profil Organisasi Uji';
        $menu['klinik']['visible'] = false;
        $menu['beranda']['position'] = 2;
        $menu['organisasi']['position'] = 1;
        $this->put(route('staff.cms.navigation.update'), ['items' => $menu])->assertSessionHasNoErrors();
        $this->get(route('beranda'))->assertSee('Profil Organisasi Uji');
        $this->assertSame(['organisasi', 'beranda'], array_slice(array_keys($settings->navigation()), 0, 2));
        $this->assertArrayNotHasKey('klinik', $settings->navigation());
    }

    public function test_seeded_and_new_articles_can_be_managed_in_the_cms(): void
    {
        $staff = User::factory()->create(['staff' => true]);
        $poster = Publication::where('slug', 'dirgahayu-babinkum-dan-ham-tni-ke-51')->sole();
        $this->get(route('baca', $poster->slug))->assertOk()->assertSee('babinkum-ham-tni-51.webp');
        $this->get(route('baca', 'sejarah-aai'))->assertNotFound();
        $this->actingAs($staff)->get(route('staff.cms.articles'))->assertOk()->assertSee($poster->title);
        $this->get(route('staff.cms.articles.edit', $poster))->assertOk()->assertSee('Poster HUT ke-51 Babinkum dan HAM TNI');
        $data = [
            'title' => 'Artikel CMS Uji', 'category' => 'Berita', 'image' => 'desk',
            'summary' => 'Ringkasan artikel CMS.',
            'sections' => [['heading' => 'Subjudul CMS', 'body' => 'Isi bagian CMS.']],
            'is_published' => false,
        ];
        $this->post(route('staff.cms.articles.store'), $data)->assertSessionHasNoErrors();
        $article = Publication::where('title', $data['title'])->sole();
        $this->get(route('baca', $article->slug))->assertNotFound();

        $data['title'] = 'Artikel CMS Diperbarui';
        $data['is_published'] = true;
        $this->put(route('staff.cms.articles.update', $article), $data)->assertSessionHasNoErrors();
        $this->get(route('baca', $article->slug))->assertOk()->assertSee('Artikel CMS Diperbarui')->assertSee('Subjudul CMS');
        $this->delete(route('staff.cms.articles.destroy', $article))->assertRedirect(route('staff.cms.articles'));
        $this->get(route('baca', $article->slug))->assertNotFound();
        $this->assertSoftDeleted($article);
    }

    public function test_site_popup_is_staff_managed_and_shows_only_public_content(): void
    {
        $article = Publication::where('slug', 'rapat-final-pelantikan-dpp-aai-2026-2031')->sole();
        $admin = User::factory()->create(['staff' => true]);
        $data = [
            'heading' => 'Pemberitahuan AAI', 'location' => 'home',
            'news_enabled' => true, 'article_id' => $article->id,
            'live_enabled' => true, 'live_title' => 'Rapat terbuka',
            'live_description' => 'Siaran kegiatan AAI.',
            'youtube_url' => 'https://www.youtube.com/live/AbCdEfG1234',
        ];
        $this->get(route('beranda'))->assertDontSee('id="site-announcement"', false);
        $this->actingAs(User::factory()->create())->put(route('staff.cms.popup.update'), $data)->assertForbidden();
        $this->actingAs($admin)->get(route('staff.cms.popup'))->assertOk()->assertSee('Pratinjau popup');
        $this->put(route('staff.cms.popup.update'), array_replace($data, [
            'youtube_url' => 'https://youtube.com.example.test/live/AbCdEfG1234',
        ]))->assertSessionHasErrors('youtube_url');
        $this->put(route('staff.cms.popup.update'), array_replace($data, ['live_title' => null]))
            ->assertSessionHasErrors('live_title');
        $this->put(route('staff.cms.popup.update'), $data)->assertSessionHasNoErrors();

        $this->get(route('beranda'))->assertSee('Pemberitahuan AAI')->assertSee('Rapat terbuka')
            ->assertSee('id="site-announcement"', false)->assertSee('class="live-dock-player"', false)
            ->assertSee('src="https://www.youtube-nocookie.com/embed/AbCdEfG1234?playsinline=1&amp;autoplay=1&amp;mute=1"', false)
            ->assertSee('allow="autoplay; encrypted-media;', false)
            ->assertSee('referrerpolicy="strict-origin-when-cross-origin"', false)
            ->assertDontSee('Tonton di sini');
        $this->get(route('organisasi'))->assertDontSee('id="site-announcement"', false)->assertDontSee('class="live-dock-player"', false);
        $this->get(route('staff.cms.popup.preview'))->assertOk()->assertSee('data-announcement-preview', false);

        $this->put(route('staff.cms.popup.update'), array_replace($data, ['location' => 'public']))->assertSessionHasNoErrors();
        $this->get(route('organisasi'))->assertSee('Rapat terbuka');
        $this->put(route('staff.cms.popup.update'), array_replace($data, ['live_autoplay' => false]))->assertSessionHasNoErrors();
        $this->get(route('beranda'))->assertSee('src="https://www.youtube-nocookie.com/embed/AbCdEfG1234?playsinline=1"', false)
            ->assertDontSee('autoplay=1', false);
        $article->update(['is_published' => false]);
        $this->get(route('beranda'))->assertSee('Rapat terbuka')->assertDontSee('Baca berita')
            ->assertDontSee('id="site-announcement"', false)->assertSee('class="live-dock-player"', false);
    }

    public function test_popup_shows_selected_published_articles_in_order(): void
    {
        $agenda = Publication::where('slug', 'agenda-rapat-dan-pelantikan-dpp-aai-2026')->sole();
        $meeting = Publication::where('slug', 'rapat-final-pelantikan-dpp-aai-2026-2031')->sole();
        $draft = Publication::where('slug', 'aai-gandeng-ubaya-dan-untar')->sole();
        $draft->update(['is_published' => false]);
        $this->actingAs(User::factory()->create(['staff' => true]));

        $data = [
            'heading' => 'Informasi AAI', 'location' => 'home',
            'news_enabled' => true, 'live_enabled' => false,
        ];
        $this->put(route('staff.cms.popup.update'), $data)->assertSessionHasErrors('article_ids');
        $this->put(route('staff.cms.popup.update'), $data + [
            'article_ids' => [$agenda->id, $draft->id],
        ])->assertSessionHasErrors('article_ids.1');
        $this->put(route('staff.cms.popup.update'), $data + [
            'article_ids' => [$meeting->id, $agenda->id],
        ])->assertSessionHasNoErrors();

        $this->get(route('staff.cms.popup.preview'))->assertOk()
            ->assertSeeInOrder([$agenda->title, $meeting->title])
            ->assertSee('1 dari 2')->assertSee('data-announcement-step="1"', false)
            ->assertDontSee($draft->title);
        $this->get(route('staff.cms.popup'))->assertSee('name="article_ids[]"', false)
            ->assertSee('name="featured_article_id"', false);

        $this->put(route('staff.cms.popup.update'), $data + [
            'article_ids' => [$agenda->id], 'featured_article_id' => $meeting->id,
        ])->assertSessionHasErrors('featured_article_id');
        $this->put(route('staff.cms.popup.update'), $data + [
            'article_ids' => [$agenda->id, $meeting->id], 'featured_article_id' => $meeting->id,
        ])->assertSessionHasNoErrors();
        $this->get(route('staff.cms.popup.preview'))
            ->assertSeeInOrder(['Berita utama', $meeting->title, $agenda->title]);

        $meeting->delete();
        $this->get(route('beranda'))->assertSee('data-announcement-slide', false)
            ->assertDontSee('data-announcement-step', false)->assertDontSee($meeting->title)
            ->assertDontSee('Berita utama');
    }

    public function test_video_popup_labels_recordings_and_plays_direct_video_without_an_embed(): void
    {
        $this->actingAs(User::factory()->create(['staff' => true]));
        $data = [
            'heading' => 'Informasi AAI', 'location' => 'home',
            'news_enabled' => false, 'live_enabled' => true, 'live_title' => 'LIVE',
        ];
        app(SiteContent::class)->store('popup', $data + ['video_id' => 'AbCdEfG1234']);
        $this->get(route('beranda'))->assertSee('Video AAI')
            ->assertSee('Minimize')
            ->assertSee('youtube-nocookie.com/embed/AbCdEfG1234')
            ->assertDontSee('Siaran langsung')->assertDontSee('live-dock-dot')
            ->assertDontSee('<h2>LIVE</h2>', false)->assertDontSee('Buka di YouTube');

        $this->put(route('staff.cms.popup.update'), $data + [
            'live_is_broadcast' => true, 'youtube_url' => 'https://youtu.be/ZyXwVuT9876?si=share',
        ])->assertSessionHasNoErrors();
        $this->get(route('beranda'))->assertSee('Siaran langsung')->assertSee('live-dock-dot')
            ->assertSee('youtube-nocookie.com/embed/ZyXwVuT9876');

        $url = 'https://media.example.test/rapat.webm?v=2';
        $this->put(route('staff.cms.popup.update'), array_replace($data, [
            'live_is_broadcast' => false, 'live_title' => 'Rekaman rapat', 'youtube_url' => $url,
        ]))->assertSessionHasNoErrors();
        $this->get(route('beranda'))->assertSee('Video AAI')->assertSee('Rekaman rapat')
            ->assertSee('<video class="live-dock-player" data-video-src="'.$url.'"', false)
            ->assertSee('controls playsinline', false)->assertSee('autoplay muted', false)
            ->assertDontSee('youtube-nocookie.com')->assertDontSee('live-dock-dot');
        $this->get(route('staff.cms.popup'))->assertSee($url);
        $this->get(route('staff.cms.popup.preview'))->assertSee('data-video-src="'.$url.'"', false);
    }

    public function test_shared_site_text_updates_the_header_and_footer(): void
    {
        $admin = User::factory()->create(['staff' => true]);
        $copy = app(SiteContent::class)->page('tampilan-umum');
        $copy['logo'] = 'keep';
        $copy['brand_name'] = 'Nama Bersama AAI';
        $copy['youtube_url'] = 'https://www.youtube.com/@aai-id-uji';
        $this->actingAs($admin)->put(route('staff.cms.pages.update', 'tampilan-umum'), ['copy' => $copy])
            ->assertSessionHasNoErrors();
        $this->get(route('beranda'))->assertSee('Nama Bersama AAI')->assertSee('https://www.youtube.com/@aai-id-uji');
    }

    public function test_cms_maintenance_uses_a_staff_only_allowlist_and_deployment_switch(): void
    {
        config(['aai.cms_maintenance_enabled' => false]);
        $member = User::factory()->create();
        $staff = User::factory()->create(['staff' => true]);

        $url = route('staff.cms.maintenance.run');
        $this->actingAs($member)->get(route('staff.cms.maintenance'))->assertForbidden();
        $this->post($url, ['command' => 'migrate'])->assertForbidden();
        $this->actingAs($staff)->get(route('staff.cms.maintenance'))->assertOk()->assertSee('dinonaktifkan');
        $this->post($url, ['command' => 'migrate'])->assertForbidden();

        config(['aai.cms_maintenance_enabled' => true]);
        $this->post($url, ['command' => 'migrate:fresh'])->assertSessionHasErrors('command');
        Artisan::shouldReceive('call')->once()->with('migrate', ['--force' => true, '--no-interaction' => true])->andReturn(0);
        Artisan::shouldReceive('output')->once()->andReturn('Nothing to migrate.');
        $this->post($url, ['command' => 'migrate'])->assertRedirect(route('staff.cms.maintenance'))
            ->assertSessionHas('maintenance_result.success', true);
    }
}
