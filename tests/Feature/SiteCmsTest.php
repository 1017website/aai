<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\SiteContentEntry;
use App\Models\User;
use App\Services\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_membership_document_copy_refreshes_saved_defaults_and_preserves_custom_copy(): void
    {
        SiteContentEntry::create([
            'key' => 'page:keanggotaan',
            'data' => [
                'isi_halaman_1' => 'Mendaftar melalui DPC',
                'isi_halaman_2' => 'Sebutkan nama DPC saat mendaftar. Anggota lama dapat mencantumkan NIA yang telah dimiliki. Untuk calon anggota baru, siapkan dua nama DPC.',
                'isi_halaman_4' => 'Identitas, riwayat hidup, dan foto profil formal.',
                'isi_halaman_5' => 'Ijazah Sarjana Hukum serta dokumen pengangkatan dan sumpah advokat.',
                'isi_halaman_6' => 'Bukti pembayaran iuran sesuai petunjuk sekretariat.',
                'isi_halaman_7' => 'Kartu dan verifikasi anggota',
                'isi_halaman_8' => 'Setelah peninjauan awal, anggota melengkapi profil dan berkas. Verifikasi akhir memerlukan profil dan dokumen lengkap serta pemeriksaan pembayaran. Anggota yang terverifikasi dapat melihat kartu dan membagikan tautan profil profesinya.',
            ],
        ]);
        SiteContentEntry::create([
            'key' => 'page:bantuan',
            'data' => [
                'isi_halaman_3' => 'Anggota lama menyertakan NIA yang sudah dimiliki. Calon anggota baru menyiapkan dua nama DPC.',
                'isi_halaman_7' => 'Pratinjau kartu tersedia setelah sekretariat menyetujui verifikasi akhir. Pemeriksaan pembayaran merupakan bagian tersendiri dalam proses ini.',
            ],
        ]);
        $migration = require database_path('migrations/2026_12_17_000001_refresh_membership_document_copy.php');
        $migration->up();
        $migration = require database_path('migrations/2026_12_17_000003_refresh_membership_and_help_copy.php');
        $migration->up();
        $migration = require database_path('migrations/2026_12_18_000002_refresh_branch_registration_copy.php');
        $migration->up();

        $this->get(route('keanggotaan'))->assertOk()
            ->assertSee('Mendaftar melalui website aai.id')
            ->assertSee('memilih kota atau kabupaten cabang pada formulir pendaftaran')
            ->assertDontSee('dua nama DPC')
            ->assertSee('KTP dan foto profil formal.')
            ->assertSee('Ijazah Sarjana Hukum dan ijazah kelanjutan')
            ->assertSee('Berita Acara Sumpah (BAS) terbaru')
            ->assertSee('Kartu dan verifikasi anggota')
            ->assertSee('Proses ini tidak dipungut biaya apa pun.')
            ->assertSee('Anggota yang terverifikasi dapat melihat kartu dan membagikan tautan profil profesinya.')
            ->assertDontSee('pemeriksaan pembayaran')->assertDontSee('riwayat hidup');
        $this->get(route('bantuan'))->assertOk()
            ->assertSee('Anggota lama menggunakan NIA untuk mengaktifkan akun.')
            ->assertDontSee('dua nama DPC')
            ->assertSee('Pendaftaran, penerbitan kartu, dan perpanjangan keanggotaan tidak dipungut biaya.');
    }

    public function test_member_card_help_refreshes_saved_defaults_and_preserves_custom_copy(): void
    {
        SiteContentEntry::create([
            'key' => 'page:bantuan',
            'data' => [
                'isi_halaman_5' => 'Sekretariat meninjau permohonan terlebih dahulu. Setelah disetujui, anggota melengkapi profil dan berkas pendukung. Pendaftaran hingga penerbitan kartu awal tidak dipungut biaya.',
                'isi_halaman_6' => 'Kapan kartu anggota bisa dilihat?',
                'isi_halaman_7' => 'Pratinjau kartu tersedia setelah sekretariat menyetujui verifikasi akhir. Pendaftaran hingga penerbitan kartu awal tidak dipungut biaya.',
                'isi_halaman_10' => 'Bagaimana cara mengaktifkan akun di DPC?',
            ],
        ]);
        $migration = require database_path('migrations/2026_12_17_000005_refresh_member_card_help_copy.php');
        $migration->up();
        $migration = require database_path('migrations/2026_12_18_000001_refresh_membership_fee_copy.php');
        $migration->up();

        $this->get(route('bantuan'))->assertOk()
            ->assertSee('Bagaimana cara melihat kartu dan mengecek masa berlakunya?')
            ->assertSee('pilih Lihat kartu di halaman Keanggotaan saya')
            ->assertSee('Pindai QR di sisi depan untuk memeriksa status aktif.')
            ->assertSee('Sisi belakang memuat periode kartu yang berlaku untuk semua anggota')
            ->assertSee('Hubungi sekretariat untuk cetak kartu atau salinan PDF.')
            ->assertSee('Pindai QR atau pilih Buka verifikasi')
            ->assertSee('Pendaftaran, penerbitan kartu, dan perpanjangan keanggotaan tidak dipungut biaya.')
            ->assertSee('Bagaimana cara mengaktifkan akun di DPC?');
    }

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

    public function test_contact_page_displays_only_configured_addresses(): void
    {
        $primary = 'Alamat utama yang sudah tersimpan';
        SiteContentEntry::create(['key' => 'page:kontak', 'data' => ['isi_halaman_2' => $primary]]);
        $contact = route('kontak');
        $edit = route('staff.cms.pages.edit', 'kontak');
        $update = route('staff.cms.pages.update', 'kontak');
        $copy = app(SiteContent::class)->page('kontak');
        unset($copy['additional_addresses']);

        $response = $this->get($contact)->assertOk()->assertSee($primary);
        $this->assertSame(1, substr_count($response->getContent(), 'class="contact-address"'));
        $this->put($update, ['copy' => $copy])->assertRedirect(route('login'));

        $staff = User::factory()->create(['staff' => true]);
        $this->actingAs($staff)->get($edit)->assertOk()->assertSee('Tambah alamat');
        $addresses = ['Alamat kantor kedua', "Alamat kantor ketiga\nLantai 2"];
        $this->put($update, ['copy' => $copy + ['additional_addresses' => [null, $addresses[0], '  ', $addresses[1]]]])
            ->assertRedirect($edit)->assertSessionHasNoErrors();
        $this->get($edit)->assertOk()->assertSee($addresses[1]);
        $response = $this->get($contact)->assertOk()->assertSeeInOrder([$primary, ...$addresses]);
        $this->assertSame(3, substr_count($response->getContent(), 'class="contact-address"'));

        $this->put($update, ['copy' => $copy + ['additional_addresses' => [['invalid']]]])
            ->assertSessionHasErrors('copy.additional_addresses.0');
        $this->put($update, ['copy' => $copy])->assertSessionHasNoErrors();
        $this->get($contact)->assertSee($addresses[0]);

        $this->put($update, ['copy' => $copy + ['additional_addresses' => [null]]])->assertSessionHasNoErrors();
        $response = $this->get($contact)->assertOk()->assertSee($primary)->assertDontSee($addresses[0]);
        $this->assertSame(1, substr_count($response->getContent(), 'class="contact-address"'));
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

    public function test_uploaded_article_cover_follows_publication_status_and_can_be_changed(): void
    {
        Storage::fake('local');
        $staff = User::factory()->create(['staff' => true]);
        $data = [
            'title' => 'Artikel dengan sampul', 'category' => 'Berita', 'summary' => 'Ringkasan artikel.',
            'body' => 'Isi artikel.', 'alt' => 'Foto gedung', 'is_published' => false,
        ];

        $this->actingAs($staff)->post(route('staff.cms.articles.store'), $data + [
            'image_upload' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('image_upload');
        $this->post(route('staff.cms.articles.store'), $data + [
            'image_upload' => UploadedFile::fake()->image('sampul.png')->size(5121),
        ])->assertSessionHasErrors('image_upload');
        $this->post(route('staff.cms.articles.store'), $data + [
            'image_upload' => UploadedFile::fake()->image('sampul.png'),
        ])->assertSessionHasNoErrors();

        $article = Publication::where('title', $data['title'])->sole();
        $cover = $article->imageUrl();
        Storage::disk('local')->assertExists(Publication::IMAGE_DIRECTORY.'/'.$article->image);
        $this->get(route('staff.cms.articles.edit', $article))->assertOk()->assertSee($cover);
        $this->get($cover)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->post(route('logout'));
        $this->get($cover)->assertNotFound();

        $data['is_published'] = true;
        $this->actingAs($staff)->put(route('staff.cms.articles.update', $article), $data + ['image' => 'keep'])
            ->assertSessionHasNoErrors();
        $this->post(route('logout'));
        $this->get($cover)->assertOk();
        $this->get(route('beranda'))->assertSee($cover);
        $this->get(route('publikasi'))->assertSee($cover);
        $this->get(route('baca', $article->slug))->assertSee($cover)->assertSee('alt="Foto gedung"', false)
            ->assertSee('<meta property="og:image" content="'.$cover.'">', false);

        $this->actingAs($staff)->put(route('staff.cms.articles.update', $article), $data + ['image' => 'library'])
            ->assertSessionHasNoErrors();
        $this->get($cover)->assertNotFound();
        $this->get(route('baca', $article->slug))->assertSee('library.webp');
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

    public function test_only_the_developer_manages_admins_and_is_hidden_from_the_list(): void
    {
        $owner = User::factory()->create(['name' => 'Pemilik Portal', 'email' => User::DEVELOPER_EMAIL, 'staff' => true]);
        $staff = User::factory()->create(['staff' => true]);
        $member = User::factory()->create();
        $data = [
            'name' => 'Admin Baru', 'email' => '  Admin.Baru@example.test  ',
            'password' => 'uji-sandi-admin-123', 'password_confirmation' => 'uji-sandi-admin-123',
            'staff' => false,
        ];

        $this->actingAs($member)->get(route('staff.users'))->assertForbidden();
        $this->post(route('staff.users.store'), $data)->assertForbidden();
        $this->actingAs($staff)->get(route('staff.cms.index'))->assertOk()->assertDontSee('Master User');
        $this->get(route('staff.users'))->assertForbidden();
        $this->post(route('staff.users.store'), $data)->assertForbidden();

        $this->actingAs($owner)->get(route('staff.users'))->assertOk()->assertSee($staff->email)
            ->assertDontSee($member->email)->assertDontSee($owner->email)->assertDontSee($owner->name);
        $this->post(route('staff.users.store'), array_replace($data, ['email' => strtoupper($owner->email)]))
            ->assertSessionHasErrors('email');
        $this->post(route('staff.users.store'), $data)->assertSessionHasNoErrors()->assertRedirect(route('staff.users'));

        $admin = User::where('email', 'admin.baru@example.test')->sole();
        $this->assertTrue($admin->staff);
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertTrue(Hash::check($data['password'], $admin->password));
        $this->get(route('staff.users'))->assertSee($admin->email);
        $this->post(route('staff.users.store'), $data)->assertSessionHasErrors('email');

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => $data['password']])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('sekretariat'));
        $this->get(route('staff.cms.index'))->assertOk()->assertDontSee('Master User')->assertDontSee('Pemeliharaan');
    }

    public function test_cms_maintenance_uses_a_developer_only_allowlist_and_deployment_switch(): void
    {
        config(['aai.cms_maintenance_enabled' => false]);
        $member = User::factory()->create();
        $staff = User::factory()->create(['staff' => true]);
        $developer = User::factory()->create(['email' => User::DEVELOPER_EMAIL, 'staff' => true]);

        $url = route('staff.cms.maintenance.run');
        $this->actingAs($member)->get(route('staff.cms.maintenance'))->assertForbidden();
        $this->post($url, ['command' => 'migrate'])->assertForbidden();
        $this->actingAs($staff)->get(route('staff.cms.index'))->assertOk()->assertDontSee('Pemeliharaan');
        $this->get(route('staff.cms.maintenance'))->assertForbidden();
        $this->post($url, ['command' => 'migrate'])->assertForbidden();
        $this->actingAs($developer)->get(route('staff.cms.maintenance'))->assertOk()->assertSee('dinonaktifkan');
        $this->post($url, ['command' => 'migrate'])->assertForbidden();

        config(['aai.cms_maintenance_enabled' => true]);
        $this->post($url, ['command' => 'migrate:fresh'])->assertSessionHasErrors('command');
        Artisan::shouldReceive('call')->once()->with('migrate', ['--force' => true, '--no-interaction' => true])->andReturn(0);
        Artisan::shouldReceive('output')->once()->andReturn('Nothing to migrate.');
        $this->post($url, ['command' => 'migrate'])->assertRedirect(route('staff.cms.maintenance'))
            ->assertSessionHas('maintenance_result.success', true);
    }
}
