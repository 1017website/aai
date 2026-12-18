<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\SiteContentEntry;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Tests\TestCase;

class MembershipWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('city_code', function (Blueprint $table) {
            $table->string('city');
            $table->string('city_code')->nullable();
        });
        Schema::create('aaion_all_fields', function (Blueprint $table) {
            $table->id('ID');
            foreach (['user_member_id', '_user_member_id', 'user_email', 'account_status', '_um_verified',
                'hide_in_members', 'user_expiry_date', 'user_card_name', 'full_name', 'display_name',
                'user_address_office_city', 'user_address_home_city', 'user_address_office_name',
                'user_board_area', 'user_address_home_province', 'user_address_office_province',
                'profile_photo', 'user_nik', 'gender', 'birth_date', 'mobile_number', 'phone_number', 'whatsapp',
                'description', 'user_member_type', 'user_board', 'user_management_position', 'user_registered',
                '_um_verified_date', 'user_address_office_email', 'user_address_office_phone', 'user_address_office_fax',
                'user_oath_court', 'user_oath_date', 'user_reference_name_1', 'user_reference_mobile_1',
                'user_reference_confirm_1', 'user_reference_name_2', 'user_reference_mobile_2', 'user_reference_confirm_2',
                'user_payment_code', 'user_payment_done', 'user_payment_date', 'user_payment_done_ext', 'user_payment_date_ext',
                'user_oath_doc', 'user_payment_proof', 'user_payment_proof_ext'] as $column) {
                $table->string($column)->nullable();
            }
            foreach (['home', 'office'] as $kind) {
                foreach (['', '_urban', '_district', '_postcode'] as $suffix) {
                    $table->string('user_address_'.$kind.$suffix)->nullable();
                }
            }
            foreach (['', '_ext', '_s2', '_s2_ext', '_s3', '_s3_ext', '_other'] as $suffix) {
                foreach (['user_title', 'user_title_university', 'user_title_year', 'user_title_doc'] as $column) {
                    $table->string($column.$suffix)->nullable();
                }
            }
        });
        DB::table('city_code')->insert(['city' => 'Bandung']);
        Storage::fake('local');
    }

    public function test_printed_card_qr_shows_a_direct_public_result_and_respects_name_visibility(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 18));
        $user = User::factory()->create(['name' => 'Anggota Uji QR']);
        $member = $user->membership()->create([
            'stage' => 'verified', 'nia' => '12345678910', 'card_token' => (string) Str::uuid(),
            'expires_on' => today(), 'directory_visible' => false,
        ]);
        $qrUrl = route('verifikasi.token', $member->card_token);

        $card = $this->actingAs($user)->get(route('member.card', $member))->assertOk()
            ->assertSee('data-card-url="'.$qrUrl.'"', false)->assertSee('href="'.$qrUrl.'"', false)
            ->assertDontSee('data-printable-card', false)->assertDontSee('data-print-card', false)
            ->assertSeeInOrder(['membership-card-front-body', 'data-card-url="'.$qrUrl.'"', 'membership-card-back'], false)
            ->assertSeeInOrder(['Depan', 'Belakang', 'Masa berlaku kartu anggota 5 tahun sejak', '18 September 2026', '18 September 2031']);
        $this->assertSame(1, substr_count($card->getContent(), 'data-card-url='));
        $this->get(route('staff.members.card', $member))->assertForbidden();
        $this->post(route('logout'));

        $this->get($qrUrl)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Kartu valid')->assertSee('Anggota terdaftar di AAI dan kartu masih aktif.')
            ->assertDontSee('name="nia"', false)->assertDontSee($user->name)
            ->assertDontSee($user->email)->assertDontSee($member->nia);
        $this->post(route('verifikasi.search'), ['nia' => $member->nia])->assertOk()->assertDontSee($user->name);

        $member->update(['directory_visible' => true, 'expires_on' => today()->subDay()]);
        $this->get($qrUrl)->assertOk()->assertSee('Masa berlaku berakhir')->assertSee($user->name)
            ->assertDontSee('Kartu valid')->assertDontSee('name="nia"', false);

        $member->update(['expires_on' => null]);
        $this->get($qrUrl)->assertOk()->assertSee('masa berlaku belum tercatat')->assertDontSee('Kartu valid');

        $member->update(['expires_on' => today()->addYear()]);
        $this->get($qrUrl)->assertOk()->assertSee('Kartu valid')->assertSee($user->name);

        $member->update(['expires_on' => '2033-01-01']);
        $this->travelTo(now()->setDate(2031, 9, 18));
        $this->get($qrUrl)->assertOk()->assertSee('Kartu valid');
        $this->travel(1)->day();
        $this->get($qrUrl)->assertOk()->assertSee('Masa berlaku kartu berakhir')->assertDontSee('Kartu valid');
        $this->post(route('verifikasi.search'), ['nia' => $member->nia])->assertOk()->assertSee('Aktif');

        $member->update(['stage' => 'review']);
        $this->get($qrUrl)->assertNotFound()->assertSee('Kartu tidak dapat diverifikasi')
            ->assertDontSee($user->name)->assertDontSee('name="nia"', false);
        $this->get(route('verifikasi.token', (string) Str::uuid()))->assertNotFound()->assertDontSee('name="nia"', false);
    }

    public function test_staff_can_extend_a_card_without_a_payment_and_keep_its_qr(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 18));
        $account = User::factory()->create();
        $staff = User::factory()->create(['staff' => true]);
        $token = (string) Str::uuid();
        $member = $account->membership()->create([
            'stage' => 'verified', 'card_token' => $token, 'expires_on' => today()->subDay(),
        ]);
        $date = today()->addYear();
        $data = ['manual_expires_on' => $date->toDateString()];
        $detail = route('staff.show', ['member' => $member, 'dari' => 'anggota']);
        $url = route('staff.members.renew', ['member' => $member, 'dari' => 'anggota']);
        $startUrl = route('staff.members.card.update', $member);
        $startDate = today()->subYearsNoOverflow(2);

        $this->get(route('verifikasi.token', $token))->assertSee('Masa berlaku berakhir');
        $this->actingAs($account)->post($url, $data)->assertForbidden();
        $this->patch($startUrl, ['card_starts_on' => $startDate->toDateString()])->assertForbidden();
        $this->actingAs($staff)->get($detail)->assertOk()->assertSee('Perpanjang masa berlaku')->assertSee($url);
        $this->patch($startUrl, ['card_starts_on' => today()->toDateString()])->assertSessionHasErrors('card_starts_on');
        $this->patch($startUrl, ['card_starts_on' => $startDate->toDateString()])->assertSessionHasNoErrors();
        $this->assertTrue($member->fresh()->starts_on->isSameDay($startDate));
        $this->post($url, ['manual_expires_on' => today()->subDay()->toDateString()])->assertSessionHasErrors('manual_expires_on');
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect($detail)
            ->assertSessionHas('status', 'Masa berlaku diperpanjang sampai '.$date->format('d/m/Y').'.');
        $this->assertSame($date->toDateString(), $member->fresh()->expires_on->toDateString());
        $this->assertTrue($member->fresh()->starts_on->isSameDay($startDate));
        $this->assertSame($token, $member->fresh()->card_token);
        $this->assertSame(0, $member->payments()->count());
        $this->get(route('verifikasi.token', $token))->assertSee('Kartu valid');

        $this->post($url, $data)->assertSessionHasErrors('manual_expires_on');
        $member->update(['stage' => 'review']);
        $this->get($detail)->assertDontSee('Simpan perpanjangan');
        $this->post($url, ['manual_expires_on' => today()->addYears(2)->toDateString()])->assertConflict();
    }

    public function test_staff_can_renew_legacy_members_before_and_after_portal_activation(): void
    {
        $staff = User::factory()->create(['staff' => true]);
        $email = 'perpanjangan@example.test';
        $record = DB::table('aaion_all_fields')->insertGetId([
            'user_card_name' => 'Anggota Arsip Perpanjangan', 'user_email' => $email, 'user_member_id' => '9200001',
            'account_status' => 'approved', '_um_verified' => 'verified', 'user_expiry_date' => today()->subDay()->timestamp,
        ], 'ID');
        $unverified = DB::table('aaion_all_fields')->insertGetId(['account_status' => 'awaiting_admin_review'], 'ID');
        $detail = route('staff.members.legacy.show', ['legacyId' => $record, 'q' => '9200001']);
        $url = route('staff.members.legacy.renew', ['legacyId' => $record, 'q' => '9200001']);
        $date = today()->addYear();
        $data = ['manual_expires_on' => $date->toDateString()];

        $this->get($detail)->assertRedirect(route('login'));
        $this->actingAs($staff)->get($detail)->assertOk()->assertSee('Perpanjang masa berlaku');
        $this->post(route('staff.members.legacy.renew', $unverified), $data)->assertConflict();
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect($detail);
        $this->assertDatabaseHas('aaion_all_fields', ['ID' => $record, 'user_expiry_date' => (string) $date->timestamp]);
        $this->post(route('verifikasi.search'), ['nia' => '9200001'])->assertSee('Aktif');
        $this->post(route('logout'));

        $activation = URL::temporarySignedRoute('activation.edit', now()->addMinutes(15), [
            'legacyId' => $record, 'emailHash' => hash_hmac('sha256', $email, config('app.key')),
        ]);
        $this->post($activation, ['password' => 'kata-sandi-arsip-2026', 'password_confirmation' => 'kata-sandi-arsip-2026'])
            ->assertSessionHasNoErrors()->assertRedirect(route('portal'));
        $member = User::where('email', $email)->firstOrFail()->membership;
        $this->assertSame($date->toDateString(), $member->expires_on->toDateString());

        $next = $date->copy()->addYear();
        $this->actingAs($staff)->post($url, ['manual_expires_on' => $next->toDateString()])
            ->assertSessionHasNoErrors()->assertRedirect($detail);
        $this->assertSame($next->toDateString(), $member->fresh()->expires_on->toDateString());
        $this->assertSame(0, $member->payments()->count());
        $this->get($detail)->assertOk()->assertSee($next->format('d/m/Y'));
    }

    public function test_member_report_and_excel_are_private_and_combine_portal_and_archive(): void
    {
        DB::table('city_code')->insert(['city' => 'Kota Bandung', 'city_code' => '32.73']);
        $archiveId = DB::table('aaion_all_fields')->insertGetId([
            'user_card_name' => '=Arsip Uji', 'user_member_id' => '00123',
            'account_status' => 'approved', '_um_verified' => 'verified', 'user_address_home_city' => '32.73',
            'user_nik' => '0123456789012345', 'mobile_number' => '081234567890',
            'user_email' => 'arsip-uji@example.test', 'user_address_home' => 'Jalan Uji 17', 'user_address_home_postcode' => '04012',
            'birth_date' => '1980-04-27', 'user_title_university_s2' => 'Universitas Uji', 'user_reference_name_2' => 'Referensi Arsip',
            'user_oath_doc' => 'lampiran-rahasia-uji.pdf', 'user_payment_date' => '2018-03-12',
            'user_expiry_date' => (string) Carbon::parse('2030-03-01', 'Asia/Jakarta')->timestamp,
        ]);
        DB::table('aaion_all_fields')->insert([
            'user_card_name' => 'Arsip Wilayah Kosong', 'account_status' => 'awaiting_admin_review',
            'user_expiry_date' => (string) Carbon::parse('2029-04-02', 'Asia/Jakarta')->timestamp,
        ]);

        $linked = User::factory()->create(['name' => 'Akun terhubung', 'email' => 'portal-uji@example.test'])->membership()->create([
            'legacy_id' => $archiveId, 'stage' => 'verified', 'nia' => '00124', 'city' => '32.73', 'expires_on' => '2032-05-17',
            'office' => 'Kantor Uji', 'oath_on' => '2020-06-08',
        ]);
        $linked->payments()->create(['status' => 'paid', 'expires_on' => '2032-05-17', 'note' => '=Catatan uji', 'proof' => 'bukti-rahasia-uji.pdf']);
        $linked->payments()->create(['status' => 'pending', 'proof' => 'bukti-kedua-uji.pdf']);
        User::factory()->create(['name' => 'Anggota Portal'])->membership()->create([
            'stage' => 'verified', 'nia' => '00999', 'city' => 'Kota Bandung',
        ]);
        $otherCity = User::factory()->create(['name' => 'Anggota Luar Kota'])->membership()->create([
            'stage' => 'verified', 'nia' => '00998', 'city' => 'Surabaya',
        ]);
        $otherCity->payments()->create(['proof' => 'iuran-luar-kota.pdf']);
        User::factory()->create(['name' => 'Calon Anggota'])->membership()->create([
            'stage' => 'screen', 'city' => 'Kota Bandung',
        ]);

        $this->get(route('staff.members.export'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('staff.members.report'))->assertForbidden();
        $this->get(route('staff.members.export'))->assertForbidden();

        $this->actingAs(User::factory()->create(['staff' => true]));
        $this->get(route('staff.members', ['q' => 'Kota Bandung']))
            ->assertOk()->assertSee('=Arsip Uji')->assertSee('Anggota Portal')
            ->assertSee('Kota Bandung')->assertDontSee('32.73')->assertDontSee('Arsip Wilayah Kosong');
        $this->get(route('staff.members', ['q' => '32.73']))
            ->assertOk()->assertSee('=Arsip Uji')->assertSee('Kota Bandung');
        $this->get(route('staff.members.report'))
            ->assertOk()->assertSee('4 entri ditampilkan')->assertSee('Wilayah belum tercatat')
            ->assertSee('id="report-city-search"', false);
        $this->get(route('staff.members.report', ['kota' => 'Kota Bandung']))
            ->assertOk()->assertSee('2 entri ditampilkan')->assertSee('Unduh Excel');

        $response = $this->get(route('staff.members.export', ['kota' => 'Kota Bandung']))
            ->assertDownload('anggota-aai-'.now('Asia/Jakarta')->toDateString().'.xlsx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $file = tempnam(sys_get_temp_dir(), 'aai-test');
        try {
            file_put_contents($file, $response->streamedContent());
            $workbook = (new Xlsx)->load($file);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('Anggota AAI', $sheet->getTitle());
            $this->assertSame(3, $sheet->getHighestDataRow());
            $this->assertSame(['Nama', 'NIA', 'Kota/Kabupaten', 'Status keanggotaan', 'Sumber data'], $sheet->rangeToArray('A1:E1')[0]);
            $this->assertSame(['Anggota Portal', '00999', 'Kota Bandung'], $sheet->rangeToArray('A2:C2')[0]);
            $this->assertSame(['=Arsip Uji', '00124', 'Kota Bandung'], $sheet->rangeToArray('A3:C3')[0]);
            $this->assertSame(DataType::TYPE_INLINE, $sheet->getCell('A3')->getDataType());
            $this->assertSame(DataType::TYPE_INLINE, $sheet->getCell('B2')->getDataType());
            $this->assertSame('17/05/2032', $sheet->getCell('F3')->getFormattedValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('F3')->getDataType());
            $this->assertSame(['portal-uji@example.test', '081234567890', '0123456789012345'], $sheet->rangeToArray('G3:I3')[0]);
            $this->assertSame(DataType::TYPE_INLINE, $sheet->getCell('I3')->getDataType());

            $details = array_combine($sheet->rangeToArray('A1:'.$sheet->getHighestDataColumn().'1')[0],
                $sheet->rangeToArray('A3:'.$sheet->getHighestDataColumn().'3')[0]);
            $this->assertSame('arsip-uji@example.test', $details['Arsip - Email']);
            $this->assertSame('Kantor Uji', $details['Portal - Kantor']);
            $this->assertSame('08/06/2020', $details['Portal - Tanggal sumpah']);
            $this->assertSame('27/04/1980', $details['Arsip - Tanggal lahir']);
            $this->assertSame('01/03/2030', $details['Arsip - Masa berlaku']);
            $this->assertSame('Jalan Uji 17', $details['Domisili - Alamat']);
            $this->assertSame('04012', $details['Domisili - Kode pos']);
            $this->assertSame('Universitas Uji', $details['Arsip - Perguruan tinggi S2']);
            $this->assertSame('Referensi Arsip', $details['Arsip - Referensi 2']);
            $this->assertSame('12/03/2018', $details['Iuran arsip - Tanggal pembayaran']);

            $dues = $workbook->getSheetByName('Riwayat Iuran');
            $this->assertSame(3, $dues->getHighestDataRow());
            $this->assertSame('00124', $dues->getCell('B3')->getFormattedValue());
            $this->assertSame('Dikonfirmasi', $dues->getCell('E3')->getFormattedValue());
            $this->assertSame('17/05/2032', $dues->getCell('F3')->getFormattedValue());
            $this->assertSame('=Catatan uji', $dues->getCell('G3')->getFormattedValue());
            $this->assertSame(DataType::TYPE_INLINE, $dues->getCell('G3')->getDataType());
            $this->assertSame('A1:G3', $dues->getAutoFilter()->getRange());
            $zip = new \ZipArchive;
            $zip->open($file);
            $strings = $zip->getFromName('xl/worksheets/sheet1.xml').$zip->getFromName('xl/worksheets/sheet2.xml');
            $this->assertStringNotContainsString('lampiran-rahasia-uji.pdf', $strings);
            $this->assertStringNotContainsString('bukti-rahasia-uji.pdf', $strings);
            $this->assertStringNotContainsString('iuran-luar-kota.pdf', $strings);
            $zip->close();
            $workbook->disconnectWorksheets();

            file_put_contents($file, $this->get(route('staff.members.export'))->streamedContent());
            $workbook = (new Xlsx)->load($file);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(5, $sheet->getHighestDataRow());
            $this->assertSame('Arsip Wilayah Kosong', $sheet->getCell('A5')->getFormattedValue());
            $this->assertSame('02/04/2029', $sheet->getCell('F5')->getFormattedValue());
            $this->assertSame(4, $workbook->getSheetByName('Riwayat Iuran')->getHighestDataRow());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    public function test_staff_can_sort_the_searched_member_list_across_portal_and_archive_pages(): void
    {
        $portal = User::factory()->create(['name' => 'Zaki Uji'])->membership()->create([
            'stage' => 'verified', 'city' => 'Bandung', 'nia' => '00201', 'expires_on' => '2032-02-01',
        ]);
        $linked = DB::table('aaion_all_fields')->insertGetId([
            'full_name' => 'Bela Uji', 'user_address_home_city' => 'Bandung', 'user_member_id' => '00100',
            'user_expiry_date' => (string) Carbon::parse('2033-04-01', 'Asia/Jakarta')->timestamp,
        ], 'ID');
        User::factory()->create()->membership()->create(['legacy_id' => $linked, 'stage' => 'verified', 'expires_on' => '2030-04-01']);
        DB::table('aaion_all_fields')->insert([
            'full_name' => 'Ari Uji', 'user_address_home_city' => 'Bandung', 'user_member_id' => '00012',
            'user_expiry_date' => (string) Carbon::parse('2031-08-03', 'Asia/Jakarta')->timestamp,
        ]);
        for ($number = 1; $number <= 23; $number++) {
            DB::table('aaion_all_fields')->insert(['full_name' => sprintf('Nara Uji %02d', $number), 'user_address_home_city' => 'Bandung']);
        }

        $this->actingAs(User::factory()->create(['staff' => true]));
        $filters = ['q' => 'Bandung', 'sort' => 'name_asc'];
        $this->get(route('staff.members', $filters))->assertOk()->assertSee('Berlaku sampai')
            ->assertSeeInOrder(['Ari Uji', 'Bela Uji', 'Nara Uji 01'])->assertDontSee('Zaki Uji')
            ->assertSee(route('staff.members', $filters + ['page' => 2]));
        $this->get(route('staff.members', $filters + ['page' => 2]))->assertOk()->assertSee('Zaki Uji')
            ->assertSee(route('staff.members.pdf', $portal))->assertDontSee('Ari Uji');
        $this->get(route('staff.members', ['sort' => 'expiry_asc']))->assertOk()
            ->assertSeeInOrder(['Bela Uji', '01/04/2030', 'Ari Uji', '03/08/2031', 'Zaki Uji', '01/02/2032', 'Nara Uji 01'])
            ->assertDontSee('01/04/2033');
        $this->get(route('staff.members', ['sort' => 'expiry_desc']))->assertOk()
            ->assertSeeInOrder(['Zaki Uji', 'Ari Uji', 'Bela Uji', 'Nara Uji 01']);
        $this->get(route('staff.members', ['sort' => 'nia_asc']))->assertOk()
            ->assertSeeInOrder(['Ari Uji', 'Bela Uji', 'Zaki Uji', 'Nara Uji 01']);
    }

    public function test_staff_can_download_private_member_pdfs_for_portal_and_archive_profiles(): void
    {
        $archiveId = DB::table('aaion_all_fields')->insertGetId([
            'full_name' => 'Kania Uji', 'user_member_id' => '00034', 'user_address_home_city' => 'Bandung',
            'user_oath_doc' => 'lampiran-arsip-uji.pdf', 'user_nik' => '3273000000000012',
            'profile_photo' => 'profile_photo.png',
            'user_address_home' => 'Jalan Mawar 18', 'user_title_university' => 'Universitas Uji',
            'user_member_type' => 'Anggota biasa', 'user_reference_name_1' => 'Rina Uji',
            'description' => str_repeat('Riwayat praktik hukum dan kegiatan organisasi. ', 35),
        ], 'ID');
        $user = User::factory()->create(['name' => 'Maria Uji', 'email' => 'maria-uji@example.test']);
        $disk = Storage::disk('local');
        config(['aai.legacy_photos' => $disk->path('arsip')]);
        $disk->putFileAs('arsip/'.$archiveId, UploadedFile::fake()->image('profile_photo.png', 180, 240), 'profile_photo.png');
        $photo = $disk->putFileAs('members/'.$user->id, UploadedFile::fake()->image('portal.jpg', 200, 290), 'portal.jpg');
        $member = $user->membership()->create([
            'stage' => 'verified', 'nia' => '00123', 'expires_on' => '2031-02-14',
            'identity' => 'members/lampiran-portal-uji.pdf', 'city' => 'Bandung', 'office' => 'Kantor Hukum Uji',
            'oath_location' => 'Pengadilan Tinggi Bandung', 'oath_on' => '2024-02-14',
        ]);
        $member->payments()->create([
            'proof' => 'members/bukti-uji.pdf', 'status' => 'paid', 'note' => 'Iuran dikonfirmasi', 'expires_on' => '2031-02-14',
        ]);
        $portalRoute = route('staff.members.pdf', $member);
        $archiveRoute = route('staff.members.legacy.pdf', $archiveId);

        $this->get($portalRoute)->assertRedirect(route('login'));
        $this->actingAs($user)->get($portalRoute)->assertForbidden();
        $this->get($archiveRoute)->assertForbidden();
        $this->actingAs(User::factory()->create(['staff' => true]));
        $this->assertStringNotContainsString('/Subtype /Image', $this->get($portalRoute)->assertOk()->getContent());
        $member->update(['photo' => $photo]);
        $portal = $this->get($portalRoute)->assertOk()->assertDownload('profil-anggota-portal-'.$member->id.'.pdf');
        $archive = $this->get($archiveRoute)->assertOk()->assertDownload('profil-anggota-arsip-'.$archiveId.'.pdf');
        $member->update(['legacy_id' => $archiveId]);
        $linked = $this->get($archiveRoute)->assertOk()->assertDownload('profil-anggota-arsip-'.$archiveId.'.pdf');
        $this->get($portalRoute)->assertOk()->assertDownload('profil-anggota-arsip-'.$archiveId.'.pdf');
        $disk->put($photo, 'Berkas foto yang rusak');
        $fallback = $this->get($portalRoute)->assertOk();

        $portalImage = '~\/Subtype\s*\/Image\s*\/Width\s+200\s*\/Height\s+290\b~';
        $archiveImage = '~\/Subtype\s*\/Image\s*\/Width\s+180\s*\/Height\s+240\b~';
        $this->assertMatchesRegularExpression($portalImage, $portal->getContent());
        $this->assertMatchesRegularExpression($archiveImage, $archive->getContent());
        $this->assertMatchesRegularExpression($portalImage, $linked->getContent());
        $this->assertDoesNotMatchRegularExpression($archiveImage, $linked->getContent());
        $this->assertMatchesRegularExpression($archiveImage, $fallback->getContent());

        foreach ([$portal, $archive, $linked] as $response) {
            $response->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            $this->assertStringNotContainsString('/EmbeddedFiles', $response->getContent());
        }

        $this->delete(route('staff.members.legacy.destroy', $archiveId))->assertRedirect();
        $this->get($archiveRoute)->assertNotFound();
        $this->get($portalRoute)->assertNotFound();
    }

    public function test_secretariat_can_confirm_and_delete_a_portal_member(): void
    {
        $user = User::factory()->create(['name' => 'Anggota Portal Uji']);
        $member = $user->membership()->create([
            'stage' => 'verified', 'nia' => '00123', 'card_token' => (string) Str::uuid(),
            'directory_visible' => true, 'city' => 'Bandung',
        ]);
        $payment = $member->payments()->create(['proof' => 'members/bukti-uji.pdf']);
        Storage::disk('local')->put($payment->proof, 'Bukti uji');
        $staff = User::factory()->create(['staff' => true]);
        $list = route('staff.members', ['q' => 'Bandung']);
        $confirm = route('staff.members.delete', ['member' => $member, 'q' => 'Bandung']);
        $destroy = route('staff.members.destroy', ['member' => $member, 'q' => 'Bandung']);

        $this->delete($destroy)->assertRedirect(route('login'));
        $this->actingAs($user)->get($confirm)->assertForbidden();
        $this->delete($destroy)->assertForbidden();

        $this->actingAs($staff)->get($list)->assertOk()->assertSee($confirm);
        $this->get($confirm)->assertOk()->assertSee($user->name)->assertSee($member->nia)
            ->assertSee($destroy)->assertSee($list)->assertSee('Batal');
        $this->assertNotSoftDeleted($member);
        $this->post($destroy, ['_method' => 'DELETE'])->assertRedirect($list)->assertSessionHas('status', 'Anggota berhasil dihapus.');
        $this->delete($destroy)->assertNotFound();

        $this->assertSoftDeleted($member);
        $this->assertSoftDeleted($user);
        $this->assertModelExists($payment);
        Storage::disk('local')->assertExists($payment->proof);
        $this->get($list)->assertOk()->assertDontSee($user->name);
        $this->get(route('staff.members.report'))->assertOk()->assertSee('0 entri ditampilkan');
        $this->get(route('payment.proof', $payment))->assertNotFound();
        $this->get(route('verifikasi.token', $member->card_token))->assertNotFound();
        $this->get(route('direktori.show', ['source' => 'portal', 'id' => $member->id]))->assertNotFound();

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deleting_archive_members_also_removes_linked_memberships_and_blocks_old_activation_links(): void
    {
        $verified = ['account_status' => 'approved', '_um_verified' => 'verified'];
        $unlinked = DB::table('aaion_all_fields')->insertGetId($verified + [
            'display_name' => 'Anggota Arsip Uji', 'user_member_id' => '00456', 'user_email' => 'arsip-uji@example.test',
        ], 'ID');
        $linked = DB::table('aaion_all_fields')->insertGetId($verified + [
            'display_name' => 'Anggota Terhubung Uji', 'user_member_id' => '00789',
        ], 'ID');
        $user = User::factory()->create();
        $member = $user->membership()->create([
            'legacy_id' => $linked, 'stage' => 'verified', 'nia' => '00789',
            'card_token' => (string) Str::uuid(), 'directory_visible' => true,
        ]);
        $activationUrl = URL::temporarySignedRoute('activation.edit', now()->addMinutes(30), [
            'legacyId' => $unlinked, 'emailHash' => hash_hmac('sha256', 'arsip-uji@example.test', config('app.key')),
        ]);

        $this->actingAs($user)->delete(route('staff.members.legacy.destroy', $unlinked))->assertForbidden();
        $this->actingAs(User::factory()->create(['staff' => true]));
        $this->get(route('staff.members.legacy.delete', $unlinked))->assertOk()->assertSee('Anggota Arsip Uji')->assertSee('00456');
        $this->delete(route('staff.members.destroy', $member))->assertNotFound();
        $this->delete(route('staff.members.legacy.destroy', $linked))->assertRedirect(route('staff.members'));
        $this->delete(route('staff.members.legacy.destroy', $unlinked))->assertRedirect(route('staff.members'));

        $this->assertSoftDeleted($member);
        $this->assertSoftDeleted($user);
        foreach ([$linked, $unlinked] as $id) {
            $this->assertDatabaseHas('deleted_legacy_members', ['legacy_id' => $id]);
            $this->assertDatabaseHas('aaion_all_fields', ['ID' => $id]);
            $this->get(route('staff.members.legacy.show', $id))->assertNotFound();
            $this->get(route('direktori.show', ['source' => 'arsip', 'id' => $id]))->assertNotFound();
        }
        $this->get(route('staff.members'))->assertOk()->assertDontSee('Anggota Arsip Uji')->assertDontSee('Anggota Terhubung Uji');
        $this->get(route('staff.members.report'))->assertOk()->assertSee('0 entri ditampilkan');
        $this->get(route('verifikasi.token', $member->card_token))->assertNotFound();
        $this->post(route('verifikasi.search'), ['nia' => '00456'])->assertOk()->assertDontSee('Anggota Arsip Uji');
        $this->post(route('verifikasi.search'), ['nia' => '00789'])->assertOk()->assertDontSee('Anggota Terhubung Uji');

        $this->post(route('logout'));
        $this->post($activationUrl, ['password' => 'legacy-password', 'password_confirmation' => 'legacy-password'])
            ->assertNotFound();
    }

    public function test_a_deleted_portal_membership_still_reserves_its_nia(): void
    {
        $member = User::factory()->create()->membership()->create(['stage' => 'verified', 'nia' => '00123']);
        $applicant = User::factory()->create()->membership()->create([
            'stage' => 'review', 'city' => 'Bandung', 'oath_on' => today(), 'oath_location' => 'Bandung',
            'identity' => 'identitas.pdf', 'diploma' => 'ijazah.pdf', 'oath_document' => 'sumpah.pdf',
            'office' => 'Kantor Uji', 'photo' => 'foto.png', 'bas_document' => 'bas.pdf',
            'reference_one' => 'Referensi 1', 'reference_two' => 'Referensi 2',
        ]);
        $applicant->payments()->create(['proof' => 'bukti.pdf', 'status' => 'paid']);

        $this->actingAs(User::factory()->create(['staff' => true]))
            ->delete(route('staff.members.destroy', $member))->assertRedirect(route('staff.members'));
        $this->post(route('staff.update', $applicant), [
            'decision' => 'issue', 'nia' => $member->nia, 'expires_on' => today()->addYear()->toDateString(),
        ])->assertSessionHasErrors('nia');
        $this->assertSame('review', $applicant->fresh()->stage);
    }

    public function test_payment_workflow_is_removed_from_the_member_portal_and_secretariat(): void
    {
        SiteContentEntry::create(['key' => 'membership:payments', 'data' => ['instructions' => 'Transfer ke Bank Uji.']]);
        $user = User::factory()->create();
        $member = $user->membership()->create(['stage' => 'verified']);
        $payment = $member->payments()->create(['proof' => 'bukti-lama.pdf', 'status' => 'pending']);
        $staff = User::factory()->create(['staff' => true]);

        $this->actingAs($user)->get(route('anggota'))->assertOk()
            ->assertDontSee('Iuran anggota')->assertDontSee('Transfer ke Bank Uji.');
        $this->post('/anggota/iuran', ['proof' => UploadedFile::fake()->create('bukti-baru.pdf')])->assertNotFound();

        $this->actingAs($staff)->get(route('sekretariat'))->assertOk()->assertDontSeeText('Iuran');
        $this->get(route('staff.applications'))->assertOk()->assertDontSeeText('Iuran');
        $this->get(route('staff.cms.index'))->assertOk()->assertDontSeeText('Pembayaran');
        $this->get(route('staff.show', $member))->assertOk()
            ->assertSee('Perpanjang masa berlaku')->assertDontSee('Bukti iuran');
        $this->get('/sekretariat/iuran')->assertNotFound();
        $this->get('/sekretariat/cms/pembayaran')->assertNotFound();
        $this->put('/sekretariat/cms/pembayaran', ['instructions' => 'Instruksi baru'])->assertNotFound();
        $this->post("/sekretariat/pengajuan/{$member->id}/iuran/{$payment->id}", ['decision' => 'paid'])->assertNotFound();
        $this->assertSame(1, $member->payments()->count());
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_registration_review_card_and_publication_use_server_state(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17));
        config(['mail.default' => 'array']);
        $this->get(route('daftar'))->assertOk()->assertSee('Cari kota atau kabupaten')
            ->assertSee('name="city" required', false)->assertSee('aai/searchable-select.js')
            ->assertSee('type="date" name="oath_on"', false)->assertSee('aai/portal-calendar.js')
            ->assertSee('Bulan sebelumnya');
        $this->postJson(route('register.store'))->assertUnprocessable()->assertJsonValidationErrors([
            'name', 'email', 'city', 'oath_on', 'oath_location', 'password', 'password_confirmation',
        ]);
        $this->assertDatabaseCount('users', 0);
        $this->post(route('register.store'), [
            'name' => 'Anggota Uji Alur', 'email' => 'anggota@example.test', 'city' => 'Bandung',
            'oath_on' => '2020-01-01', 'oath_location' => 'Bandung',
            'password' => 'testing-password', 'password_confirmation' => 'testing-password',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'anggota@example.test')->firstOrFail();
        $member = $user->membership;
        $message = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Verifikasi alamat email AAI', $message->getSubject());
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertStringContainsString('Tautan ini berlaku selama 60 menit.', $message->getTextBody());
        $this->assertStringContainsString('lang="id"', $message->getHtmlBody());
        $this->assertStringNotContainsString('Verify Email Address', $message->getHtmlBody());
        preg_match('~https?://\S+~', $message->getTextBody(), $link);
        $this->get(route('anggota'))->assertRedirect(route('verification.notice'));
        $this->get($link[0])->assertRedirect(route('dashboard'));
        $this->get(route('anggota'))->assertOk()->assertSee('Menunggu peninjauan awal');
        $this->get(route('sekretariat'))->assertForbidden();

        $staff = User::factory()->create(['staff' => true]);
        $this->actingAs($staff)->get(route('sekretariat'))->assertOk()->assertSee('Anggota Uji Alur');
        $this->get(route('staff.show', $member))->assertOk()->assertSee('Email portal')->assertSee('Sudah dikonfirmasi');
        $this->get(route('staff.applications', ['stage' => 'screen']))->assertOk()->assertSee('Anggota Uji Alur');
        $this->get(route('staff.applications', ['stage' => 'review']))->assertOk()->assertDontSee('Anggota Uji Alur');
        $this->post(route('staff.update', $member), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('profile', $member->fresh()->stage);

        $this->actingAs($user->fresh())->get(route('anggota'))->assertOk()
            ->assertSee('Pilih berkas')->assertSee('Belum ada berkas')->assertDontSee('name="proof"', false)
            ->assertDontSee('Iuran anggota')->assertSee('aai/member-forms.js')->assertSee('KTP')
            ->assertSee('Ijazah Sarjana Hukum')->assertSee('Ijazah pendidikan terakhir')
            ->assertSee('aria-describedby="latest_diploma-formats" required', false)
            ->assertDontSee('name="dpc_one"', false)->assertDontSee('name="dpc_two"', false)
            ->assertDontSee('name="oath_document"', false)
            ->assertSee('name="bas_document" accept="application/pdf,.pdf"', false)
            ->assertSee('aria-describedby="bas_document-formats" required', false);
        $pdf = fn () => UploadedFile::fake()->createWithContent('berkas.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
        $headers = ['Accept' => 'application/json'];
        $this->post(route('member.profile'), [], $headers)->assertUnprocessable()->assertJsonValidationErrors([
            'city', 'oath_on', 'oath_location', 'office', 'photo', 'identity', 'diploma', 'latest_diploma',
            'bas_document',
        ]);
        $profile = [
            'city' => 'Bandung', 'oath_on' => '2020-01-01', 'oath_location' => 'Bandung',
            'office' => 'Kantor Advokat Uji',
        ];
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertNull($member->fresh()->identity);

        $redirect = route('anggota', absolute: false);
        $photo = UploadedFile::fake()->createWithContent('foto.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD3sAAAAASUVORK5CYII='
        ));
        $profileWithDocuments = $profile + [
            'identity' => $pdf(), 'diploma' => $pdf(), 'latest_diploma' => $pdf(), 'photo' => $photo,
        ];
        $this->post(route('member.profile'), $profileWithDocuments, $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('bas_document');
        $renamedPhoto = new UploadedFile($photo->getPathname(), 'bas.pdf', 'application/pdf', UPLOAD_ERR_OK, true);
        $this->post(route('member.profile'), $profileWithDocuments + [
            'bas_document' => $renamedPhoto,
        ], $headers)->assertUnprocessable()->assertJsonPath('errors.bas_document.0', 'BAS (Berita Acara Sumpah) harus berupa berkas PDF.');
        $this->post(route('member.profile'), $profileWithDocuments + ['bas_document' => $pdf()->size(8193)], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('bas_document');
        $this->post(route('member.profile'), $profileWithDocuments + ['bas_document' => $pdf()], $headers)
            ->assertOk()->assertJsonPath('redirect', $redirect)->assertSessionHas('status', 'Profil telah disimpan.');

        $basPath = $member->fresh()->bas_document;
        $latestDiplomaPath = $member->fresh()->latest_diploma;
        Storage::disk('local')->assertExists($basPath);
        Storage::disk('local')->assertExists($latestDiplomaPath);
        $basUrl = route('member.file', [$member, 'bas_document']);
        $latestDiplomaUrl = route('member.file', [$member, 'latest_diploma']);
        $this->post(route('member.profile'), $profile, $headers)->assertOk();
        $this->assertSame($basPath, $member->fresh()->bas_document);
        $this->assertSame($latestDiplomaPath, $member->fresh()->latest_diploma);
        $this->get($basUrl.'?isi=1')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get($latestDiplomaUrl.'?isi=1')->assertOk()->assertHeader('content-type', 'application/pdf');

        $photoUrl = route('member.file', [$member, 'photo']);
        $photoPreview = route('member.file', [$member, 'photo', 'pratinjau' => 1]);
        $this->get(route('anggota'))->assertOk()->assertSee($photoPreview)->assertSee($basUrl)
            ->assertDontSee('aria-describedby="bas_document-formats" required', false);
        $this->get($photoUrl)->assertOk()->assertHeader('content-type', 'image/png');
        $this->get($photoPreview)->assertOk()->assertSee('Kembali ke detail');
        $this->getJson($photoPreview)->assertOk()->assertJsonPath('isPdf', false)
            ->assertJsonPath('previewUrl', $photoUrl.'?isi=1');
        $identity = route('member.file', [$member, 'identity']);
        $this->get($identity)->assertOk()->assertSee('Pratinjau berkas');
        $this->get($identity.'?isi=1')->assertOk()->assertHeader('content-type', 'application/pdf');
        $member->refresh()->update(['bas_document' => null]);
        $this->post(route('member.submit'), [], $headers)->assertUnprocessable()->assertJsonValidationErrors('bas_document');
        $member->update(['bas_document' => $basPath, 'latest_diploma' => null]);
        $this->post(route('member.submit'), [], $headers)->assertUnprocessable()->assertJsonValidationErrors('latest_diploma');
        $member->update(['latest_diploma' => $latestDiplomaPath, 'office' => null]);
        $this->post(route('member.submit'), [], $headers)->assertUnprocessable()->assertJsonValidationErrors('profile');
        $this->post(route('member.profile'), $profile, $headers)->assertOk();
        $this->post(route('member.submit'))->assertSessionHasNoErrors();
        $this->assertSame('review', $member->fresh()->stage);
        $this->assertSame(0, $member->payments()->count());

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('member.file', [$member, 'identity']))->assertNotFound();
        $this->getJson($photoPreview)->assertNotFound();
        $this->get($basUrl)->assertNotFound();
        $this->get($latestDiplomaUrl)->assertNotFound();
        $this->actingAs($staff)->get(route('staff.show', $member))->assertOk()
            ->assertDontSee('Bukti iuran')->assertSee($basUrl)->assertSee($latestDiplomaUrl)
            ->assertDontSee('Nama DPC 1')->assertDontSee('Nama DPC 2');
        $this->getJson($basUrl)->assertOk()->assertJsonPath('isPdf', true);
        $card = ['decision' => 'issue', 'nia' => 'AAI-TEST-2026-987654', 'starts_on' => '2026-09-18'];
        $this->get(route('staff.show', $member))->assertOk()->assertSee('id="issue-expiry-calendar"', false)
            ->assertSee('id="issue-start-calendar"', false)
            ->assertSee('aai/portal-calendar.js')->assertDontSee('Lihat dan cetak kartu');
        $this->post(route('staff.update', $member), array_replace($card, ['starts_on' => '2019-09-18']))
            ->assertSessionHasErrors('expires_on');
        $this->post(route('staff.update', $member), $card)->assertSessionHasNoErrors();
        $member->refresh();
        $this->assertSame('verified', $member->stage);
        $this->assertSame('2026-09-18', $member->starts_on->toDateString());
        $this->assertSame('2031-09-18', $member->expires_on->toDateString());
        $printUrl = route('staff.members.card', $member);
        $member->update(['dpc_one' => 'DPC tersimpan pertama', 'dpc_two' => 'DPC tersimpan kedua']);
        $this->get(route('staff.show', $member))->assertOk()->assertSee('Lihat dan cetak kartu')->assertSee($printUrl)
            ->assertDontSee('DPC tersimpan pertama')->assertDontSee('DPC tersimpan kedua');
        $this->get(route('member.card', $member))->assertRedirect($printUrl);
        $this->get($printUrl)->assertOk()->assertSee('Sekretariat')->assertSee('data-printable-card', false)
            ->assertSee('Cetak kedua sisi')->assertSee(route('staff.show', $member))
            ->assertDontSee($photoUrl)->assertDontSee('Officium Nobile')
            ->assertSeeInOrder(['Depan', 'Belakang', 'Masa berlaku kartu anggota 5 tahun sejak', '18 September 2026', '18 September 2031']);
        $this->actingAs($other)->get(route('member.card', $member))->assertNotFound();
        $this->actingAs($user->fresh())->get(route('member.card', $member))->assertOk()
            ->assertSee('data-card-url', false)->assertDontSee($photoUrl)->assertDontSee('Cetak kedua sisi')->assertDontSee('data-printable-card', false)
            ->assertSeeInOrder(['Masa berlaku kartu anggota 5 tahun sejak', '18 September 2026', '18 September 2031']);
        $this->get($printUrl.'?dari=anggota')->assertForbidden();
        $this->post(route('member.visibility'), ['directory_visible' => '1'])->assertSessionHasNoErrors();

        Auth::logout();
        $this->get(route('verifikasi.token', $member->card_token))->assertOk()->assertSee('Anggota Uji Alur')->assertDontSee($user->email);
        $this->post(route('verifikasi.search'), ['nia' => $member->nia])->assertOk()->assertSee('Aktif')->assertDontSee($user->email);

        $receipt = $member->payments()->create(['proof' => $basPath, 'status' => 'paid']);
        $proofUrl = route('payment.proof', $receipt);
        $this->actingAs($other)->get($proofUrl)->assertNotFound();
        $this->actingAs($staff)->getJson($proofUrl)->assertOk()->assertJsonPath('isPdf', true)
            ->assertJsonPath('previewUrl', $proofUrl.'?isi=1')->assertHeader('cache-control', 'no-store, private');

        $publication = $this->post(route('staff.publish.store'), ['title' => 'Berita Uji', 'category' => 'Berita',
            'image' => 'desk', 'summary' => 'Ringkasan berita uji.', 'body' => 'Isi berita uji.']);
        $publication->assertRedirect();
        $article = Publication::where('title', 'Berita Uji')->sole();
        $this->get(route('baca', $article->slug))->assertOk()->assertSee('Isi berita uji.');
    }

    public function test_legacy_exact_verification_respects_hidden_and_duplicate_numbers(): void
    {
        $table = DB::table('aaion_all_fields');
        $table->insert(['_user_member_id' => '010000000001', 'account_status' => 'approved',
            '_um_verified' => 'verified', 'display_name' => 'Terbuka Uji', 'user_email' => 'private@example.test']);
        $table->insert(['_user_member_id' => '010000000002', 'account_status' => 'approved',
            '_um_verified' => 'verified', 'display_name' => 'Tertutup Uji', 'hide_in_members' => 'hidden']);
        $this->post(route('verifikasi.search'), ['nia' => '010000000001'])->assertOk()->assertSee('Terbuka Uji')->assertDontSee('private@example.test');
        $this->post(route('verifikasi.search'), ['nia' => '010000000002'])->assertDontSee('Tertutup Uji');
        $this->post(route('verifikasi.search'), ['nia' => '01000000000'])->assertDontSee('Terbuka Uji');
        $table->insert(['user_member_id' => '010000000001', 'account_status' => 'approved', '_um_verified' => 'unverified']);
        $this->post(route('verifikasi.search'), ['nia' => '010000000001'])->assertDontSee('Terbuka Uji');
    }

    public function test_directory_names_and_details_share_the_same_visibility_rules(): void
    {
        DB::table('city_code')->insert(['city' => 'Kota Adm. Jakarta Selatan', 'city_code' => '31.74']);
        $visible = ['account_status' => 'approved', '_um_verified' => 'verified', 'user_address_office_city' => '31.74'];
        $archive = DB::table('aaion_all_fields')->insertGetId($visible + [
            'display_name' => 'Anggota Arsip Terlihat', 'user_email' => 'arsip-rahasia@example.test', 'user_nik' => '3111222233334444',
        ]);
        $hidden = DB::table('aaion_all_fields')->insertGetId($visible + ['display_name' => 'Anggota Arsip Tersembunyi', 'hide_in_members' => 'hidden']);
        $linked = DB::table('aaion_all_fields')->insertGetId($visible + ['display_name' => 'Arsip Sudah Terhubung']);
        $member = User::factory()->create(['name' => 'Anggota Portal Terlihat'])->membership()->create([
            'legacy_id' => $linked, 'stage' => 'verified', 'directory_visible' => true, 'city' => '31.74',
        ]);
        $viewer = User::factory()->create();
        $viewer->membership()->create(['stage' => 'verified']);
        $portalUrl = route('direktori.show', ['source' => 'portal', 'id' => $member->id, 'q' => 'Jakarta']);
        $archiveUrl = route('direktori.show', ['source' => 'arsip', 'id' => $archive, 'q' => 'Jakarta']);

        $this->get($archiveUrl)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($portalUrl)->assertForbidden();
        $this->actingAs($viewer)->get(route('direktori', ['q' => 'Jakarta']))->assertOk()
            ->assertSee($portalUrl)->assertSee($archiveUrl)->assertSee('Kota Adm. Jakarta Selatan')
            ->assertDontSee('31.74')->assertDontSee('Anggota Arsip Tersembunyi')->assertDontSee('Arsip Sudah Terhubung');
        $this->get($archiveUrl)->assertOk()->assertSee('Anggota Arsip Terlihat')->assertSee('Kota Adm. Jakarta Selatan')
            ->assertSee(route('direktori', ['q' => 'Jakarta']))->assertDontSee('arsip-rahasia@example.test')
            ->assertDontSee('3111222233334444')->assertDontSee('Buka detail Sekretariat');
        $this->get($portalUrl)->assertOk()->assertSee('Anggota Portal Terlihat')->assertDontSee($member->user->email);
        $this->get(route('direktori.show', ['source' => 'arsip', 'id' => $hidden]))->assertNotFound();
        $this->get(route('direktori.show', ['source' => 'arsip', 'id' => $linked]))->assertNotFound();
        $member->update(['directory_visible' => false]);
        $this->get($portalUrl)->assertNotFound();

        $this->actingAs(User::factory()->create(['staff' => true]))->get($archiveUrl)->assertOk()
            ->assertSee(route('staff.members.legacy.show', $archive));
    }

    public function test_activation_uses_signed_link_for_the_recorded_email(): void
    {
        config(['mail.default' => 'array']);
        DB::table('city_code')->insert(['city' => 'Kota Tanjungpinang', 'city_code' => '21.71']);
        $legacyId = DB::table('aaion_all_fields')->insertGetId([
            '_user_member_id' => '010000000010', 'user_email' => 'lama@example.test',
            'account_status' => 'approved', '_um_verified' => 'verified', 'display_name' => 'Anggota Lama Uji',
            'user_address_office_city' => '99.99', 'user_address_home_city' => '21.71',
        ]);
        $this->get(route('activation.request'))->assertOk()->assertSee('Aktifkan akun portal satu kali');
        $this->post(route('activation.send'), ['nia' => '010000000010'])->assertRedirect();
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->first()->getOriginalMessage();
        $this->assertSame('Aktivasi akun anggota AAI', $message->getSubject());
        $text = $message->getTextBody();
        $this->assertStringContainsString('Tautan ini berlaku selama 30 menit.', $text);
        preg_match('~https?://\S+~', $text, $link);
        $this->get($link[0])->assertOk();
        $this->post($link[0], ['password' => 'legacy-password', 'password_confirmation' => 'legacy-password'])
            ->assertRedirect(route('portal'));
        $user = User::where('email', 'lama@example.test')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame($legacyId, $user->membership->legacy_id);
        $this->assertSame('verified', $user->membership->stage);
        $this->assertSame('Kota Tanjungpinang', $user->membership->city);
        $this->assertNotNull($user->membership->card_token);
        $this->post($link[0], ['password' => 'different-password', 'password_confirmation' => 'different-password'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 1);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'legacy-password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('anggota'))->assertOk()->assertSee('Terverifikasi');

        $archiveUrl = route('staff.members.legacy.show', $legacyId);
        $archiveCard = route('staff.members.card', ['member' => $user->membership, 'dari' => 'arsip']);
        $this->actingAs(User::factory()->create(['staff' => true]))->get($archiveUrl)->assertOk()
            ->assertSee($archiveCard)->assertSee('Lihat akun portal');
        $this->get(route('staff.members'))->assertOk()->assertSee('Lihat akun portal');
        $this->get($archiveCard)->assertOk()->assertSee('Cetak kedua sisi')->assertSee($archiveUrl);
    }

    public function test_application_lists_and_member_details_show_city_names_instead_of_codes(): void
    {
        DB::table('city_code')->insert([
            ['city' => 'Kota Depok', 'city_code' => '32.74'],
            ['city' => 'Kota Denpasar', 'city_code' => '51.71'],
            ['city' => '99.99', 'city_code' => '99.99'],
        ]);
        $applicant = User::factory()->create(['name' => 'Pemohon Uji']);
        $application = $applicant->membership()->create(['stage' => 'profile', 'city' => '3274']);
        $issued = User::factory()->create(['name' => 'Anggota Kota Uji'])->membership()->create([
            'stage' => 'verified', 'city' => '51.71', 'nia' => '00123', 'card_token' => (string) Str::uuid(),
        ]);
        $unknown = User::factory()->create(['name' => 'Anggota Wilayah Uji'])->membership()->create([
            'stage' => 'screen', 'city' => '99.99.01',
        ]);
        $this->get(route('daftar'))->assertOk()->assertSee('Kota Depok')->assertDontSee('99.99');

        $this->actingAs(User::factory()->create(['staff' => true]));
        $this->get(route('sekretariat'))->assertOk()->assertSee('Belum tercatat')->assertDontSee('99.99.01');
        $this->get(route('staff.applications'))->assertOk()
            ->assertSee('Kota Depok')->assertSee('Kota Denpasar')->assertSee('00123')->assertSee('Belum tercatat')
            ->assertDontSee('3274')->assertDontSee('51.71')->assertDontSee('99.99.01');
        $this->get(route('staff.applications', ['q' => 'Depok']))->assertOk()
            ->assertSee('Pemohon Uji')->assertDontSee('Anggota Kota Uji');
        $this->get(route('staff.show', $issued))->assertOk()->assertSee('Kota Denpasar')->assertDontSee('51.71');
        $this->get(route('staff.show', $unknown))->assertOk()->assertSee('Belum tercatat')->assertDontSee('99.99.01');
        $this->get(route('staff.members.card', $issued))->assertOk()->assertSee('Kota Denpasar')->assertDontSee('51.71');

        $this->actingAs($applicant)->get(route('anggota'))->assertOk()
            ->assertSee('value="Kota Depok" selected', false)->assertDontSee('3274')->assertDontSee('99.99');
        $this->assertSame('3274', $application->fresh()->city);
    }

    public function test_legacy_members_completing_their_profile_must_fill_all_fields_and_can_reuse_an_archived_photo(): void
    {
        $legacyId = DB::table('aaion_all_fields')->insertGetId(['account_status' => 'approved']);
        $user = User::factory()->create();
        $member = $user->membership()->create(['legacy_id' => $legacyId, 'stage' => 'profile']);
        $headers = ['Accept' => 'application/json'];

        $this->actingAs($user)->get(route('anggota'))->assertOk()
            ->assertSee('Semua kolom wajib diisi.')
            ->assertSee('name="office" maxlength="200" value="" required', false)
            ->assertDontSee('name="dpc_one"', false)
            ->assertDontSee('name="dpc_two"', false)
            ->assertSee('aria-describedby="photo-formats" required', false)
            ->assertSee('aria-describedby="bas_document-formats" required', false);
        $this->post(route('member.profile'), [], $headers)->assertUnprocessable()->assertJsonValidationErrors([
            'city', 'oath_on', 'oath_location', 'office',
            'photo', 'identity', 'diploma', 'latest_diploma', 'bas_document',
        ]);

        $disk = Storage::disk('local');
        config(['aai.legacy_photos' => $disk->path('arsip')]);
        $disk->putFileAs('arsip/'.$legacyId, UploadedFile::fake()->image('profile_photo.png'), 'profile_photo.png');
        DB::table('aaion_all_fields')->where('ID', $legacyId)->update(['profile_photo' => 'profile_photo.png']);
        $this->get(route('anggota'))->assertOk()
            ->assertDontSee('aria-describedby="photo-formats" required', false);

        $profile = [
            'city' => 'Bandung', 'oath_on' => '2020-01-01', 'oath_location' => 'Bandung',
            'office' => 'Kantor Uji',
        ];
        $pdf = fn () => UploadedFile::fake()->createWithContent('berkas.pdf', "%PDF-1.4\n%%EOF\n");
        $this->post(route('member.profile'), $profile + [
            'identity' => $pdf(), 'diploma' => $pdf(), 'latest_diploma' => $pdf(), 'bas_document' => $pdf(),
        ], $headers)->assertOk();
        $this->assertNull($member->fresh()->photo);
        $member->refresh()->update(['office' => null]);
        $this->post(route('member.submit'), [], $headers)->assertUnprocessable()->assertJsonValidationErrors('profile');

        $this->post(route('member.profile'), $profile, $headers)->assertOk();
        $this->post(route('member.submit'), [], $headers)->assertOk();
        $this->assertSame('review', $member->fresh()->stage);

        $this->actingAs(User::factory()->create(['staff' => true]))
            ->post(route('staff.update', $member), [
                'decision' => 'issue', 'nia' => '010000012345', 'expires_on' => today()->addYear()->toDateString(),
            ])->assertSessionHasNoErrors();
        $this->assertSame('verified', $member->fresh()->stage);
    }

    public function test_staff_can_issue_a_card_for_a_profile_submitted_under_the_previous_document_requirements(): void
    {
        $member = User::factory()->create()->membership()->create([
            'stage' => 'review', 'city' => 'Bandung', 'oath_on' => '2020-01-01', 'oath_location' => 'Bandung',
            'office' => 'Kantor Uji', 'reference_one' => 'Referensi Satu', 'reference_two' => 'Referensi Dua',
            'identity' => 'identitas.pdf', 'diploma' => 'ijazah.pdf', 'oath_document' => 'sumpah.pdf',
            'photo' => 'foto.png', 'bas_document' => 'bas.pdf',
        ]);
        $payment = $member->payments()->create(['proof' => 'bukti.pdf', 'status' => 'pending']);

        $this->actingAs(User::factory()->create(['staff' => true]))
            ->post(route('staff.update', $member), [
                'decision' => 'issue', 'nia' => '010000012345', 'expires_on' => today()->addYear()->toDateString(),
            ])->assertSessionHasNoErrors();

        $this->assertSame('verified', $member->fresh()->stage);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->get(route('staff.show', $member))->assertOk()
            ->assertDontSee('Bukti iuran')->assertSee('Referensi Satu');
    }

    public function test_only_staff_can_add_or_replace_an_unlinked_members_activation_email(): void
    {
        config(['mail.default' => 'array']);
        $record = DB::table('aaion_all_fields')->insertGetId([
            'display_name' => 'Anggota Tanpa Email', 'user_member_id' => '00081245',
            'account_status' => 'approved', '_um_verified' => 'verified',
        ]);
        DB::table('aaion_all_fields')->insert(['user_email' => '  ARSIP@example.test  ']);
        $portal = User::factory()->create(['email' => 'portal@example.test']);
        $staff = User::factory()->create(['staff' => true]);
        $detail = route('staff.members.legacy.show', ['legacyId' => $record, 'q' => '00081245']);
        $update = route('staff.members.legacy.email', ['legacyId' => $record, 'q' => '00081245']);
        $send = route('staff.members.legacy.activation', ['legacyId' => $record, 'q' => '00081245']);
        $transport = app('mailer')->getSymfonyTransport();
        $this->post(route('activation.send'), ['nia' => '00081245'])->assertRedirect();
        $this->assertCount(0, $transport->messages());
        $this->put($update, ['email' => 'pertama@example.test'])->assertRedirect(route('login'));
        $this->post($send, ['activation_email' => 'pertama@example.test'])->assertRedirect(route('login'));
        $this->actingAs($portal)->put($update, ['email' => 'pertama@example.test'])->assertForbidden();
        $this->post($send, ['activation_email' => 'pertama@example.test'])->assertForbidden();

        $this->actingAs($staff)->get($detail)->assertOk()->assertSee('Simpan email aktivasi')->assertDontSee($send);
        $this->from($detail)->post($send)->assertSessionHasErrors('activation');
        foreach (['', 'bukan-email', 'arsip@example.test', 'PORTAL@example.test'] as $email) {
            $this->from($detail)->put($update, ['email' => $email])->assertSessionHasErrors('email');
        }
        $this->assertDatabaseHas('aaion_all_fields', ['ID' => $record, 'user_email' => null]);
        $this->put($update, ['email' => '  PERTAMA@example.test  '])->assertSessionHasNoErrors()->assertRedirect($detail);
        $this->assertDatabaseHas('aaion_all_fields', ['ID' => $record, 'user_email' => 'pertama@example.test']);
        $this->assertCount(0, $transport->messages());
        $this->post(route('logout'));

        $this->post(route('activation.send'), ['nia' => '00081245'])->assertRedirect();
        $previousMessage = $transport->messages()->sole()->getOriginalMessage();
        $this->assertSame('pertama@example.test', $previousMessage->getTo()[0]->getAddress());
        preg_match('~https?://\S+~', $previousMessage->getTextBody(), $previousLink);

        $this->actingAs($staff)->put($update, ['email' => 'baru@example.test'])->assertSessionHasNoErrors();
        $this->get($detail)->assertOk()->assertSee($send)->assertSee('Kirim tautan aktivasi');
        $this->from($detail)->post($send, ['activation_email' => 'pertama@example.test'])->assertSessionHasErrors('activation');
        $this->assertCount(1, $transport->messages());

        $deliver = false;
        Event::listen(MessageSending::class, function () use (&$deliver) {
            return $deliver ? null : false;
        });
        $this->post($send, ['activation_email' => 'baru@example.test'])->assertSessionHasErrors([
            'activation' => 'Email belum terkirim. Silakan coba lagi.',
        ]);
        $this->assertCount(1, $transport->messages());
        $deliver = true;

        $this->post($send, ['activation_email' => 'baru@example.test'])->assertSessionHasNoErrors()->assertRedirect($detail)
            ->assertSessionHas('status', 'Tautan aktivasi telah dikirim ke baru@example.test. Tautan berlaku selama 30 menit.');
        $this->post($send, ['activation_email' => 'baru@example.test'])->assertSessionHasErrors([
            'activation' => 'Tautan baru saja diminta. Tunggu hingga 5 menit sebelum mengirim ulang.',
        ]);
        $this->post(route('logout'));
        $credentials = ['password' => 'legacy-password', 'password_confirmation' => 'legacy-password'];
        $this->post($previousLink[0], $credentials)->assertForbidden();
        $this->post(route('activation.send'), ['nia' => '00081245'])->assertRedirect();
        $this->assertCount(2, $transport->messages());
        $message = $transport->messages()->last()->getOriginalMessage();
        $this->assertSame('baru@example.test', $message->getTo()[0]->getAddress());
        preg_match('~https?://\S+~', $message->getTextBody(), $link);
        $this->post($link[0], $credentials)->assertRedirect(route('portal'));

        $account = User::where('email', 'baru@example.test')->sole();
        $this->assertTrue($account->hasVerifiedEmail());
        $this->assertSame($record, $account->membership->legacy_id);
        $this->assertSame('00081245', $account->membership->nia);
        $this->actingAs($staff)->get($detail)->assertOk()->assertDontSee('Simpan email aktivasi')->assertDontSee($send);
        $this->from($detail)->post($send, ['activation_email' => 'baru@example.test'])->assertSessionHasErrors('activation');
        $this->assertCount(2, $transport->messages());
        $this->from($detail)->put($update, ['email' => 'lain@example.test'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('aaion_all_fields', ['ID' => $record, 'user_email' => 'baru@example.test']);
    }

    public function test_legacy_archive_downloads_require_staff_and_use_only_referenced_files(): void
    {
        $record = DB::table('aaion_all_fields')->insertGetId([
            'display_name' => 'Anggota Arsip Uji', 'profile_photo' => 'profile_photo.png',
            'user_title_doc' => 'ijazah.pdf',
        ]);
        $invalid = DB::table('aaion_all_fields')->insertGetId([
            'display_name' => 'Arsip Uji Kedua', 'user_title_doc' => '../'.$record.'/ijazah.pdf',
        ]);
        $disk = Storage::disk('local');
        config(['aai.legacy_photos' => $disk->path('arsip')]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD3sAAAAASUVORK5CYII=');
        $disk->put('arsip/'.$record.'/profile_photo.png', $png);
        $disk->put('arsip/'.$record.'/profile_photo-80x80.png', $png);
        $disk->put('arsip/'.$record.'/ijazah.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");

        $photo = route('staff.members.legacy.photo', ['legacyId' => $record, 'mini' => 1]);
        $document = route('staff.members.legacy.document', [$record, 'ijazah']);
        $detail = route('staff.members.legacy.show', $record);

        $this->get($photo)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($photo)->assertForbidden();
        $this->get($detail)->assertForbidden();
        $this->get($document)->assertForbidden();
        $this->getJson($document)->assertForbidden();

        $newMember = User::factory()->create(['name' => 'Anggota Portal Uji']);
        $newMember->membership()->create(['stage' => 'verified', 'nia' => 'PORTAL-1234']);
        $this->actingAs(User::factory()->create(['staff' => true]));
        $this->get(route('staff.members'))->assertOk()->assertSee('Anggota Arsip Uji')->assertSee('Anggota Portal Uji');
        $this->get(route('staff.members', ['q' => 'PORTAL-1234']))->assertOk()->assertSee('Anggota Portal Uji')->assertDontSee('Anggota Arsip Uji');
        $this->get('/sekretariat/arsip?q=PORTAL-1234')->assertRedirect(route('staff.members', ['q' => 'PORTAL-1234']));
        $this->get($photo)
            ->assertOk()->assertHeader('content-type', 'image/png')->assertHeader('cache-control', 'no-store, private');
        $this->get($document)->assertOk()->assertSee('Pratinjau berkas')->assertSee('Unduh berkas');
        $this->get($document.'?isi=1')->assertOk()->assertHeader('content-disposition', 'inline; filename=ijazah.pdf');
        $this->get($document.'?unduh=1')->assertOk()->assertDownload('ijazah.pdf');
        $this->get(route('staff.members.legacy.document', [$invalid, 'ijazah']))->assertNotFound();
        $this->get(route('staff.members.legacy.document', [$record, 'unlisted']))->assertNotFound();
    }

    public function test_legacy_detail_displays_region_names_and_preserves_member_numbers(): void
    {
        DB::table('city_code')->insert([
            ['city' => 'Kota Adm. Jakarta Barat', 'city_code' => '31.73'],
            ['city' => 'Kota Adm. Jakarta Selatan', 'city_code' => '31.74'],
        ]);
        $record = DB::table('aaion_all_fields')->insertGetId([
            'user_member_id' => '11.02.01996',
            'user_board_area' => '31.74',
            'user_address_home_city' => '31.73', 'user_address_home_province' => '31',
            'user_address_office_city' => '31.74', 'user_address_office_province' => '31',
            'user_address_home_district' => '31.73.09', 'user_address_home_urban' => '31.73.09.1001',
            'user_address_home_postcode' => '11820',
        ]);
        $papuaRecord = DB::table('aaion_all_fields')->insertGetId(['user_address_home_province' => '92']);
        $unmapped = DB::table('aaion_all_fields')->insertGetId([
            'user_address_office_city' => '99.99', 'user_address_office_province' => '98', 'user_board_area' => '99-99',
        ]);

        $this->actingAs(User::factory()->create(['staff' => true]));
        $this->get(route('staff.members.legacy.show', $record))->assertOk()
            ->assertSeeInOrder(['11.02.01996', 'Wilayah', 'Kota Adm. Jakarta Selatan', 'Alamat domisili',
                'Kota Adm. Jakarta Barat', 'DKI Jakarta', 'Kantor', 'Kota Adm. Jakarta Selatan', 'DKI Jakarta'])
            ->assertSee('11820')->assertDontSee('31.73')->assertDontSee('31.74');
        $this->get(route('staff.members.legacy.show', $papuaRecord))->assertOk()->assertSee('Papua Barat');
        $this->get(route('staff.members.legacy.show', $unmapped))->assertOk()
            ->assertDontSee('99.99')->assertDontSee('99-99')->assertDontSee('>98<', false);
    }

    public function test_secretariat_can_recover_an_active_members_portal_email(): void
    {
        config(['mail.default' => 'array']);
        $user = User::factory()->create(['email' => 'email-lama@example.test', 'password' => 'password-portal']);
        $member = $user->membership()->create(['stage' => 'verified', 'nia' => '0012345', 'card_token' => (string) Str::uuid()]);
        $oldToken = Password::createToken($user);
        $oldVerification = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        DB::table('aaion_all_fields')->insert(['user_email' => 'arsip-terpakai@example.test']);
        $update = route('staff.members.email', $member);
        $detail = route('staff.show', $member);
        $payload = [
            'current_email' => $user->email, 'recovery_nia' => '0012345', 'recovery_verified' => '1',
            'recovery_email' => 'Alamat-Baru@example.test', 'recovery_email_confirmation' => 'Alamat-Baru@example.test',
        ];

        $this->patch($update, $payload)->assertRedirect(route('login'));
        $this->actingAs($user)->patch($update, $payload)->assertForbidden();
        $staff = User::factory()->create(['staff' => true]);
        $this->actingAs($staff)->get($detail)->assertOk()->assertSee('Ganti email portal');
        $this->patch($update, array_replace($payload, ['recovery_verified' => '0']))
            ->assertSessionHasErrors('recovery_verified');
        $this->patch($update, array_replace($payload, ['recovery_nia' => '12345']))
            ->assertSessionHasErrors('recovery_nia');
        $this->patch($update, array_replace($payload, ['recovery_email_confirmation' => 'lain@example.test']))
            ->assertSessionHasErrors('recovery_email');
        foreach ([$staff->email, 'arsip-terpakai@example.test', User::DEVELOPER_EMAIL] as $inUse) {
            $this->patch($update, array_replace($payload, [
                'recovery_email' => $inUse, 'recovery_email_confirmation' => $inUse,
            ]))->assertSessionHasErrors('recovery_email');
        }
        $staffMember = $staff->membership()->create(['stage' => 'verified', 'nia' => '0023456']);
        $this->patch(route('staff.members.email', $staffMember), $payload)->assertForbidden();
        $this->assertSame($payload['current_email'], $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->patch($update, $payload)->assertRedirect($detail)->assertSessionHasNoErrors();
        $recovered = $user->fresh();
        $this->assertSame('alamat-baru@example.test', $recovered->email);
        $this->assertFalse($recovered->hasVerifiedEmail());
        $this->assertNotNull($recovered->portal_session_version);
        $this->assertSame($member->card_token, $recovered->membership->card_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $payload['current_email']]);
        $this->patch($update, $payload)->assertSessionHasErrors('current_email');

        $this->actingAs($recovered)->get(route('anggota'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('password.update'), [
            'email' => $payload['current_email'], 'token' => $oldToken,
            'password' => 'kata-sandi-pengganti', 'password_confirmation' => 'kata-sandi-pengganti',
        ])->assertSessionHasErrors('email');
        $this->post(route('login.store'), [
            'email' => $payload['current_email'], 'password' => 'password-portal',
        ])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $recovered->email, 'password' => 'password-portal'])
            ->assertRedirect(route('dashboard'))->assertSessionHas('portal_session_version', $recovered->portal_session_version);
        $this->get(route('anggota'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('Kirim tautan konfirmasi');
        $this->get($oldVerification)->assertForbidden();
        $this->post(route('verification.send'))->assertRedirect();
        $message = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($recovered->email, $message->getTo()[0]->getAddress());
        preg_match('~https?://\S+~', $message->getTextBody(), $link);
        $this->get($link[0])->assertRedirect(route('dashboard'));
        $this->get(route('anggota'))->assertOk();
        $this->assertTrue($recovered->fresh()->hasVerifiedEmail());

        $this->post(route('logout'))->assertRedirect(route('portal'));
        $this->post(route('password.email'), ['email' => $recovered->email])->assertRedirect();
        $message = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('Pemulihan kata sandi Portal Anggota AAI', $message->getSubject());
        $this->assertSame($recovered->email, $message->getTo()[0]->getAddress());
    }

    public function test_password_reset_uses_indonesian_email_and_the_original_token(): void
    {
        config(['mail.default' => 'array']);
        $user = User::factory()->create(['email' => 'pemulihan@example.test']);
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        $message = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Pemulihan kata sandi Portal Anggota AAI', $message->getSubject());
        $this->assertStringContainsString('Atur ulang kata sandi', $message->getHtmlBody());
        $this->assertStringNotContainsString('Reset Password', $message->getHtmlBody());
        preg_match('~https?://\S+~', $message->getTextBody(), $link);
        $this->get($link[0])->assertOk()->assertSee('Atur kata sandi baru');
        $token = basename(parse_url($link[0], PHP_URL_PATH));

        $this->post(route('password.update'), [
            'email' => $user->email, 'token' => $token,
            'password' => 'kata-sandi-uji-baru', 'password_confirmation' => 'kata-sandi-uji-baru',
        ])->assertRedirect(route('portal'));
        $this->assertTrue(Hash::check('kata-sandi-uji-baru', $user->fresh()->password));
    }
}
