<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CmsMaintenanceController;
use App\Http\Controllers\LegacyStaffController;
use App\Http\Controllers\MasterUserController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberPdfController;
use App\Http\Controllers\MemberReportController;
use App\Http\Controllers\MembershipDeletionController;
use App\Http\Controllers\MembershipRenewalController;
use App\Http\Controllers\PublicationCmsController;
use App\Http\Controllers\SiteCmsController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitePopupController;
use App\Http\Controllers\StaffController;
use App\Http\Middleware\PrivatePage;
use App\Http\Middleware\Secretariat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('beranda');
Route::get('/robots.txt', [SiteController::class, 'robots'])->name('site.robots');
Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('site.sitemap');
Route::get('/media/situs/{filename}', [SiteController::class, 'image'])
    ->where('filename', '[A-Za-z0-9]{40}\.(?:jpe?g|png|webp)')->name('site.image');
Route::get('/media/artikel/{article}/{filename}', [SiteController::class, 'publicationImage'])
    ->whereNumber('article')->where('filename', '[A-Za-z0-9]{40}\.(?:jpe?g|png|webp)')->name('publication.image');
foreach (['organisasi', 'keanggotaan', 'klinik', 'kontak', 'bantuan', 'privasi'] as $page) {
    Route::view('/'.$page, 'pages.'.$page, ['activePage' => $page])->name($page);
}
Route::get('/pendidikan', [SiteController::class, 'education'])->name('pendidikan');
Route::get('/publikasi', [SiteController::class, 'publications'])->name('publikasi');
Route::get('/publikasi/{slug}', [SiteController::class, 'article'])->name('baca');
Route::redirect('/organisation', '/organisasi', 301);
Route::redirect('/about', '/organisasi#perjalanan-aai', 301);
Route::redirect('/contact', '/kontak', 301);
Route::redirect('/ppa', '/pendidikan', 301);

Route::middleware(PrivatePage::class)->group(function () {
    Route::view('/verifikasi', 'portal.verify')->name('verifikasi');
    Route::post('/verifikasi', [CardController::class, 'verify'])->middleware('throttle:12,1')->name('verifikasi.search');
    Route::get('/verifikasi/kartu/{token}', [CardController::class, 'token'])->whereUuid('token')->middleware('throttle:20,1')->name('verifikasi.token');
    Route::get('/portal', fn (Request $request) => $request->user() ? to_route('dashboard') : view('portal.login'))->name('portal');
    Route::get('/login', fn () => to_route('portal'))->name('login');

    Route::middleware('guest')->group(function () {
        Route::get('/daftar', [AccountController::class, 'registration'])->name('daftar');
        Route::post('/daftar', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
        Route::post('/portal', [AccountController::class, 'login'])->middleware('throttle:8,1')->name('login.store');
        Route::view('/aktivasi', 'portal.request-activation')->name('activation.request');
        Route::post('/aktivasi', [AccountController::class, 'requestActivation'])->middleware('throttle:4,1')->name('activation.send');
        Route::get('/aktivasi/{legacyId}/{emailHash}', [AccountController::class, 'activationForm'])
            ->whereNumber('legacyId')->middleware('signed')->name('activation.edit');
        Route::post('/aktivasi/{legacyId}/{emailHash}', [AccountController::class, 'activate'])
            ->whereNumber('legacyId')->middleware(['signed', 'throttle:6,1']);
        Route::view('/lupa-kata-sandi', 'portal.forgot')->name('password.request');
        Route::post('/lupa-kata-sandi', [AccountController::class, 'sendReset'])->middleware('throttle:4,1')->name('password.email');
        Route::get('/atur-kata-sandi/{token}', fn (Request $request, string $token) => view('portal.reset', ['token' => $token, 'email' => $request->string('email')]))->name('password.reset');
        Route::post('/atur-kata-sandi', [AccountController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/keluar', [AccountController::class, 'logout'])->name('logout');
        Route::view('/konfirmasi-email', 'portal.confirm-email')->name('verification.notice');
        Route::get('/konfirmasi-email/{id}/{hash}', [AccountController::class, 'confirmEmail'])
            ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/konfirmasi-email/kirim', [AccountController::class, 'resend'])->middleware('throttle:4,1')->name('verification.send');

        Route::middleware('verified')->group(function () {
            Route::get('/dashboard', [MemberController::class, 'dashboard'])->name('dashboard');
            Route::get('/anggota', [MemberController::class, 'show'])->name('anggota');
            Route::post('/anggota/profil', [MemberController::class, 'profile'])->name('member.profile');
            Route::post('/anggota/iuran', [MemberController::class, 'proof'])->name('member.proof');
            Route::post('/anggota/pengajuan', [MemberController::class, 'submit'])->name('member.submit');
            Route::post('/anggota/privasi', [MemberController::class, 'visibility'])->name('member.visibility');
            Route::get('/direktori', [MemberController::class, 'directory'])->middleware('throttle:15,1')->name('direktori');
            Route::get('/direktori/{source}/{id}', [MemberController::class, 'directoryDetail'])
                ->whereIn('source', ['portal', 'arsip'])->whereNumber('id')->middleware('throttle:30,1,directory-detail')->name('direktori.show');
            Route::get('/anggota/{member}/berkas/{kind}', [MemberController::class, 'file'])->name('member.file');
            Route::get('/anggota/{member}/kartu', [CardController::class, 'show'])->name('member.card');
            Route::get('/iuran/{payment}/bukti', [StaffController::class, 'proof'])->name('payment.proof');

            Route::prefix('sekretariat')->middleware(Secretariat::class)->group(function () {
                Route::get('/', [StaffController::class, 'index'])->name('sekretariat');
                Route::middleware('can:developer')->group(function () {
                    Route::get('/master-user', [MasterUserController::class, 'index'])->name('staff.users');
                    Route::post('/master-user', [MasterUserController::class, 'store'])->name('staff.users.store');
                });
                Route::get('/pengajuan', [StaffController::class, 'applications'])->name('staff.applications');
                Route::get('/iuran', [StaffController::class, 'dues'])->name('staff.dues');
                Route::get('/anggota', [LegacyStaffController::class, 'index'])->name('staff.members');
                Route::get('/anggota/sebaran', [MemberReportController::class, 'index'])->name('staff.members.report');
                Route::get('/anggota/ekspor', [MemberReportController::class, 'export'])->name('staff.members.export');
                Route::get('/anggota/{member}/kartu', [CardController::class, 'print'])->whereNumber('member')->name('staff.members.card');
                Route::patch('/anggota/{member}/kartu', [StaffController::class, 'updateCardStart'])->whereNumber('member')->name('staff.members.card.update');
                Route::get('/anggota/{member}/pdf', [MemberPdfController::class, 'portal'])->whereNumber('member')->name('staff.members.pdf');
                Route::get('/anggota/{member}/hapus', [MembershipDeletionController::class, 'confirmPortal'])->whereNumber('member')->name('staff.members.delete');
                Route::delete('/anggota/{member}', [MembershipDeletionController::class, 'destroyPortal'])->whereNumber('member')->name('staff.members.destroy');
                Route::get('/anggota/lama/{legacyId}', [LegacyStaffController::class, 'show'])->whereNumber('legacyId')->name('staff.members.legacy.show');
                Route::put('/anggota/lama/{legacyId}/email-aktivasi', [LegacyStaffController::class, 'updateActivationEmail'])->whereNumber('legacyId')->name('staff.members.legacy.email');
                Route::post('/anggota/lama/{legacyId}/kirim-aktivasi', [LegacyStaffController::class, 'sendActivation'])->whereNumber('legacyId')->name('staff.members.legacy.activation');
                Route::get('/anggota/lama/{legacyId}/pdf', [MemberPdfController::class, 'archive'])->whereNumber('legacyId')->name('staff.members.legacy.pdf');
                Route::get('/anggota/lama/{legacyId}/hapus', [MembershipDeletionController::class, 'confirmArchive'])->whereNumber('legacyId')->name('staff.members.legacy.delete');
                Route::delete('/anggota/lama/{legacyId}', [MembershipDeletionController::class, 'destroyArchive'])->whereNumber('legacyId')->name('staff.members.legacy.destroy');
                Route::post('/anggota/lama/{legacyId}/perpanjang', [MembershipRenewalController::class, 'archive'])->whereNumber('legacyId')->name('staff.members.legacy.renew');
                Route::post('/anggota/{member}/perpanjang', [MembershipRenewalController::class, 'portal'])->whereNumber('member')->name('staff.members.renew');
                Route::get('/anggota/lama/{legacyId}/berkas/{kind}', [LegacyStaffController::class, 'document'])->whereNumber('legacyId')->name('staff.members.legacy.document');
                Route::get('/anggota/lama/{legacyId}/foto', [LegacyStaffController::class, 'photo'])->whereNumber('legacyId')->name('staff.members.legacy.photo');
                Route::get('/arsip', fn (Request $request) => to_route('staff.members', $request->only('q', 'sort', 'page')));
                Route::get('/arsip/{legacyId}', fn (Request $request, int $legacyId) => to_route('staff.members.legacy.show', ['legacyId' => $legacyId] + $request->only('q', 'sort', 'page')))->whereNumber('legacyId');
                Route::get('/arsip/{legacyId}/berkas/{kind}', [LegacyStaffController::class, 'document'])->whereNumber('legacyId');
                Route::get('/arsip/{legacyId}/foto', [LegacyStaffController::class, 'photo'])->whereNumber('legacyId');
                Route::redirect('/publikasi/baru', '/sekretariat/cms/artikel/baru');
                Route::post('/publikasi', [PublicationCmsController::class, 'store'])->name('staff.publish.store');
                Route::prefix('cms')->name('staff.cms.')->group(function () {
                    Route::get('/', [SiteCmsController::class, 'index'])->name('index');
                    Route::get('/halaman/{page}', [SiteCmsController::class, 'edit'])->name('pages.edit');
                    Route::put('/halaman/{page}', [SiteCmsController::class, 'update'])->name('pages.update');
                    Route::get('/menu', [SiteCmsController::class, 'navigation'])->name('navigation');
                    Route::put('/menu', [SiteCmsController::class, 'saveNavigation'])->name('navigation.update');
                    Route::get('/pembayaran', [SiteCmsController::class, 'paymentSettings'])->name('payments');
                    Route::put('/pembayaran', [SiteCmsController::class, 'savePaymentSettings'])->name('payments.update');
                    Route::get('/pendidikan/{id}', [SiteCmsController::class, 'program'])->whereNumber('id')->name('programs.edit');
                    Route::put('/pendidikan/{id}', [SiteCmsController::class, 'updateProgram'])->whereNumber('id')->name('programs.update');
                    Route::middleware('can:developer')->group(function () {
                        Route::get('/pemeliharaan', [CmsMaintenanceController::class, 'index'])->name('maintenance');
                        Route::post('/pemeliharaan', [CmsMaintenanceController::class, 'run'])->name('maintenance.run');
                    });
                    Route::get('/popup', [SitePopupController::class, 'edit'])->name('popup');
                    Route::put('/popup', [SitePopupController::class, 'update'])->name('popup.update');
                    Route::get('/popup/pratinjau', [SitePopupController::class, 'preview'])->name('popup.preview');
                    Route::get('/artikel', [PublicationCmsController::class, 'index'])->name('articles');
                    Route::get('/artikel/baru', [PublicationCmsController::class, 'create'])->name('articles.create');
                    Route::post('/artikel', [PublicationCmsController::class, 'store'])->name('articles.store');
                    Route::get('/artikel/{article}', [PublicationCmsController::class, 'edit'])->whereNumber('article')->name('articles.edit');
                    Route::put('/artikel/{article}', [PublicationCmsController::class, 'update'])->whereNumber('article')->name('articles.update');
                    Route::get('/artikel/{article}/hapus', [PublicationCmsController::class, 'confirmDelete'])->whereNumber('article')->name('articles.delete');
                    Route::delete('/artikel/{article}', [PublicationCmsController::class, 'destroy'])->whereNumber('article')->name('articles.destroy');
                });
                Route::get('/pengajuan/{member}', [StaffController::class, 'show'])->name('staff.show');
                Route::post('/pengajuan/{member}', [StaffController::class, 'update'])->name('staff.update');
                Route::post('/pengajuan/{member}/iuran/{payment}', [StaffController::class, 'payment'])->name('staff.payment');
            });
        });
    });
});
