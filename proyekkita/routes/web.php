<?php

use App\Enums\UserRole;
use App\Http\Controllers\AgreementCancellationController;
use App\Http\Controllers\AgreementComposeController;
use App\Http\Controllers\AgreementController;
use App\Http\Controllers\AgreementResponseController;
use App\Http\Controllers\ApplicationCancellationController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CandidateApplicationController;
use App\Http\Controllers\CandidateEvaluationController;
use App\Http\Controllers\CandidateExperienceController;
use App\Http\Controllers\CandidatePaymentController;
use App\Http\Controllers\CandidatePortfolioController;
use App\Http\Controllers\CandidateProfileController;
use App\Http\Controllers\CandidateSelectionController;
use App\Http\Controllers\CandidateSkillController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfilUsahaController;
use App\Http\Controllers\ProgressUpdateController;
use App\Http\Controllers\ProjectClosureController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectDiscoveryController;
use App\Http\Controllers\ProjectModerationController;
use App\Http\Controllers\ProjectMonitoringController;
use App\Http\Controllers\PublishedProjectController;
use App\Http\Controllers\RatingSummaryController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\SubmissionReviewController;
use App\Http\Controllers\UmkmEvaluationController;
use App\Http\Controllers\UmkmVerificationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Entry point: jika sudah login (kandidat/umkm) langsung ke PBI-40; tamu/setelah logout ke landing.
Route::get('/', function (Request $request) {
    $user = $request->user();
    if ($user) {
        $role = $user->role ?? null;
        $roleValue = strtolower(
            $role instanceof \BackedEnum ? (string) $role->value : (string) $role
        );

        $controller = app(RatingSummaryController::class);

        if ($roleValue === 'umkm' || $role === UserRole::Umkm) {
            return $controller->umkmIndex($request);
        }

        if ($roleValue === 'kandidat' || $role === UserRole::Kandidat) {
            return $controller->candidateIndex($request);
        }
    }

    return view('landing');
})->name('landing');

// [FR-01] Halaman publik khusus tamu: masuk dan registrasi.
Route::middleware('guest')->group(function () {
    // PBI-44: Login
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');

    // PBI-43: Registrasi
    Route::get('daftar/{role}', [AuthController::class, 'showRegister'])
        ->whereIn('role', ['umkm', 'kandidat'])
        ->name('register');
    Route::post('daftar/{role}', [AuthController::class, 'register'])
        ->whereIn('role', ['umkm', 'kandidat'])
        ->name('register.store');
});

// PBI-45: logout (POST) hanya untuk pengguna yang sudah login.
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// PBI-41: semua peran (admin, UMKM, kandidat) melihat dan mengelola notifikasi aktivitasnya sendiri.
// Route dipakai bersama tanpa prefiks peran; lonceng navbar dan menu sidebar mengarah ke notifikasi.index.
Route::middleware('auth')->prefix('notifikasi')->name('notifikasi.')->controller(NotificationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::patch('tandai-semua-dibaca', 'markAllRead')->name('dibaca-semua');
    Route::delete('sudah-dibaca', 'destroyRead')->name('hapus-dibaca');
    Route::get('{notification}/buka', 'open')->whereNumber('notification')->name('buka');
    Route::patch('{notification}/dibaca', 'markRead')->whereNumber('notification')->name('dibaca');
    Route::delete('{notification}', 'destroy')->whereNumber('notification')->name('hapus');
});

// Middleware untuk kandidat
Route::middleware(['auth', 'role:kandidat'])->prefix('kandidat')->name('kandidat.')->group(function () {
    // PBI-02: kandidat mengelola data pribadi dan akademik
    Route::get('profil/data-diri', [CandidateProfileController::class, 'edit'])->name('profil.datadiri');
    Route::put('profil/data-diri', [CandidateProfileController::class, 'update'])->name('profil.datadiri.update');

    // Rute keterampilan
    Route::get('profil', [CandidateSkillController::class, 'edit'])->name('profil.edit');
    Route::get('profil/keterampilan', [CandidateSkillController::class, 'edit'])->name('profil.keterampilan.edit');
    Route::post('profil/keterampilan', [CandidateSkillController::class, 'store'])->name('profil.keterampilan.store');
    Route::put('profil/keterampilan', [CandidateSkillController::class, 'update'])->name('profil.keterampilan.update');
    Route::delete('profil/keterampilan/{skill}', [CandidateSkillController::class, 'destroy'])->name('profil.keterampilan.destroy');

    // PBI-04: kandidat mengelola pengalaman kerja pada profil
    Route::get('profil/pengalaman', [CandidateExperienceController::class, 'edit'])->name('profil.pengalaman.edit');
    Route::post('profil/pengalaman', [CandidateExperienceController::class, 'store'])->name('profil.pengalaman.store');
    Route::put('profil/pengalaman/{experience}', [CandidateExperienceController::class, 'update'])->name('profil.pengalaman.update');
    Route::delete('profil/pengalaman/{experience}', [CandidateExperienceController::class, 'destroy'])->name('profil.pengalaman.destroy');

    // PBI-05: portofolio kandidat
    Route::get('profil/portofolio', [CandidatePortfolioController::class, 'edit'])->name('profil.portofolio');
    Route::post('profil/portofolio', [CandidatePortfolioController::class, 'store'])->name('profil.portofolio.store');
    Route::put('profil/portofolio/{portfolio}', [CandidatePortfolioController::class, 'update'])->name('profil.portofolio.update');
    Route::delete('profil/portofolio/{portfolio}', [CandidatePortfolioController::class, 'destroy'])->name('profil.portofolio.destroy');
    Route::get('profil/portofolio/{portfolio}/berkas', [CandidatePortfolioController::class, 'file'])->name('profil.portofolio.file');

    // PBI-14: daftar proyek terbuka dan halaman detail proyek
    Route::get('proyek', [ProjectDiscoveryController::class, 'index'])->name('proyek.index');
    Route::get('proyek/{project}', [ProjectDiscoveryController::class, 'show'])->name('proyek.show');

    // PBI-16: kandidat mengajukan lamaran ke proyek terbuka
    Route::post('proyek/{project}/lamaran', [ApplicationController::class, 'store'])->name('proyek.lamaran.store');

    // PBI-35: kandidat melihat dan mengonfirmasi penerimaan pembayaran
    Route::get('pembayaran', [CandidatePaymentController::class, 'index'])->name('pembayaran.index');
    Route::patch('pembayaran/{payment}/konfirmasi', [CandidatePaymentController::class, 'confirm'])
        ->whereNumber('payment')
        ->name('pembayaran.konfirmasi');
    Route::patch('pembayaran/{payment}/laporkan', [CandidatePaymentController::class, 'report'])
        ->whereNumber('payment')
        ->name('pembayaran.laporkan');
    Route::get('pembayaran/{payment}/bukti', [CandidatePaymentController::class, 'proof'])
        ->whereNumber('payment')
        ->name('pembayaran.bukti');

    // Alias per-kesepakatan (dipakai Dusk PBI-35): menampilkan halaman pembayaran yang sama
    Route::get('kesepakatan/{agreement}/pembayaran', [CandidatePaymentController::class, 'index'])
        ->whereNumber('agreement')
        ->name('kesepakatan.pembayaran.index');

    // PBI-17: kandidat memantau status lamaran yang diajukan
    Route::get('lamaran', [CandidateApplicationController::class, 'index'])->name('lamaran.index');

    // PBI-18: kandidat membatalkan lamaran
    Route::patch('lamaran/{application}/batal', ApplicationCancellationController::class)
        ->whereNumber('application')
        ->name('lamaran.cancel');

    // PBI-31: kandidat menyerahkan hasil pekerjaan (Versi 1) dan melihat riwayat versi
    Route::get('kesepakatan/{agreement}/penyerahan', [SubmissionController::class, 'index'])
        ->whereNumber('agreement')
        ->name('kesepakatan.penyerahan.index');
    Route::post('kesepakatan/{agreement}/penyerahan', [SubmissionController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.penyerahan.store');
    Route::get('kesepakatan/{agreement}/penyerahan/{submission}/berkas', [SubmissionController::class, 'file'])
        ->whereNumber(['agreement', 'submission'])
        ->name('kesepakatan.penyerahan.berkas');

    // PBI-26: kandidat melihat daftar, detail, dan status kesepakatan
    Route::get('kesepakatan', [AgreementController::class, 'candidateIndex'])->name('kesepakatan.index');
    Route::get('kesepakatan/{agreement}', [AgreementController::class, 'candidateShow'])
        ->whereNumber('agreement')
        ->name('kesepakatan.show');

    // PBI-25: kandidat menanggapi kesepakatan
    Route::get('kesepakatan/{agreement}/tanggapi', [AgreementResponseController::class, 'show'])
        ->whereNumber('agreement')
        ->name('kesepakatan.tanggapi');
    Route::post('kesepakatan/{agreement}/tanggapi', [AgreementResponseController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.tanggapi.store');

    // PBI-27: kandidat mengajukan pembatalan kesepakatan aktif
    Route::post('kesepakatan/{agreement}/pembatalan', [AgreementCancellationController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.pembatalan.store');

    // PBI-28: kandidat menanggapi permintaan pembatalan dari UMKM (per pengajuan)
    Route::get('kesepakatan/{agreement}/pembatalan/{cancellation}', [AgreementCancellationController::class, 'show'])
        ->whereNumber(['agreement', 'cancellation'])
        ->name('kesepakatan.pembatalan.show');
    Route::post('kesepakatan/{agreement}/pembatalan/{cancellation}/tanggapan', [AgreementCancellationController::class, 'respond'])
        ->whereNumber(['agreement', 'cancellation'])
        ->name('kesepakatan.pembatalan.respond');

    // PBI-29: kandidat melaporkan progres pekerjaan pada kesepakatan aktif
    Route::post('kesepakatan/{agreement}/progres', [ProgressUpdateController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.progres.store');

    // PBI-38: kandidat mengevaluasi UMKM setelah kesepakatan selesai
    Route::get('evaluasi', [UmkmEvaluationController::class, 'index'])
        ->name('evaluasi.index');
    Route::get('kesepakatan/{agreement}/evaluasi', [UmkmEvaluationController::class, 'create'])
        ->whereNumber('agreement')
        ->name('kesepakatan.evaluasi.create');
    Route::post('kesepakatan/{agreement}/evaluasi', [UmkmEvaluationController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.evaluasi.store');

    // PBI-39 / PBI-40: kandidat melihat riwayat pengalaman kerja, rata-rata penilaian, dan evaluasi yang ia berikan ke UMKM
    Route::get('riwayat', [RatingSummaryController::class, 'candidateIndex'])->name('riwayat.index');
});

// Middleware untuk UMKM
Route::middleware(['auth', 'role:umkm'])->prefix('umkm')->name('umkm.')->group(function () {
    // PBI-01: UMKM mengelola profil usaha dan melihat status verifikasi
    Route::get('profil', [ProfilUsahaController::class, 'edit'])->name('profil.edit');
    Route::put('profil', [ProfilUsahaController::class, 'update'])->name('profil.update');

    // PBI-9, 10, 11, 13: proyek UMKM mensyaratkan profil usaha sudah diisi
    Route::middleware('umkm.profile')->group(function () {
        Route::get('proyek', [ProjectMonitoringController::class, 'index'])->name('proyek.index');
        Route::get('proyek/buat', [ProjectController::class, 'create'])->name('proyek.create');
        Route::post('proyek', [ProjectController::class, 'store'])->name('proyek.store');
        Route::get('proyek/{project}/ubah', [ProjectController::class, 'edit'])->name('proyek.edit');
        Route::put('proyek/{project}', [ProjectController::class, 'update'])->name('proyek.update');
        Route::get('proyek/{project}/tinjau', [ProjectController::class, 'review'])->name('proyek.review');
        Route::post('proyek/{project}/ajukan', [ProjectController::class, 'submit'])->name('proyek.submit');

        // PBI-22: UMKM memperbarui proyek yang sudah dipublikasikan
        Route::get('proyek/{project}/perbarui', [PublishedProjectController::class, 'edit'])->name('proyek.perbarui');
        Route::put('proyek/{project}/perbarui', [PublishedProjectController::class, 'update'])->name('proyek.perbarui.simpan');

        // PBI-23: UMKM menutup proyek yang sudah dipublikasikan
        Route::patch('proyek/{project}/tutup', ProjectClosureController::class)->name('proyek.tutup');
    });

    Route::get('seleksi', [CandidateSelectionController::class, 'index'])->name('seleksi.index');
    Route::get('seleksi/pelamar/{application}', [CandidateSelectionController::class, 'show'])
        ->whereNumber('application')
        ->name('seleksi.show');
    Route::post('seleksi/pelamar/{application}/keputusan', [CandidateSelectionController::class, 'decide'])
        ->whereNumber('application')
        ->name('seleksi.keputusan');
    Route::get('seleksi/pelamar/{application}/portofolio/{portfolio}', [CandidateSelectionController::class, 'portfolioFile'])
        ->whereNumber(['application', 'portfolio'])
        ->name('seleksi.portofolio');

    // PBI-24: UMKM menyusun dan mengirim kesepakatan pekerjaan untuk pelamar yang sudah diterima
    Route::post('seleksi/pelamar/{application}/kesepakatan', [AgreementComposeController::class, 'store'])
        ->whereNumber('application')
        ->name('kesepakatan.store');
    Route::get('kesepakatan/{agreement}/susun', [AgreementComposeController::class, 'edit'])
        ->whereNumber('agreement')
        ->name('kesepakatan.edit');
    Route::put('kesepakatan/{agreement}/susun', [AgreementComposeController::class, 'update'])
        ->whereNumber('agreement')
        ->name('kesepakatan.update');

    // PBI-26: UMKM melihat daftar, detail, dan status kesepakatan
    Route::get('kesepakatan', [AgreementController::class, 'umkmIndex'])->name('kesepakatan.index');
    Route::get('kesepakatan/{agreement}', [AgreementController::class, 'umkmShow'])
        ->whereNumber('agreement')
        ->name('kesepakatan.show');

    // PBI-32: UMKM meninjau hasil pekerjaan dan mengunduh berkas penyerahan
    Route::get('kesepakatan/{agreement}/tinjau', [SubmissionReviewController::class, 'index'])
        ->whereNumber('agreement')
        ->name('kesepakatan.tinjau.index');
    Route::post('kesepakatan/{agreement}/tinjau', [SubmissionReviewController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.tinjau.store');
    Route::get('kesepakatan/{agreement}/penyerahan/{submission}/berkas', [SubmissionReviewController::class, 'file'])
        ->whereNumber(['agreement', 'submission'])
        ->name('kesepakatan.penyerahan.berkas');

    // PBI-37: UMKM mengevaluasi kandidat setelah kesepakatan selesai
    Route::get('evaluasi', [CandidateEvaluationController::class, 'index'])->name('evaluasi.index');
    Route::get('kesepakatan/{agreement}/evaluasi-kandidat', [CandidateEvaluationController::class, 'create'])
        ->whereNumber('agreement')
        ->name('kesepakatan.evaluasi.create');
    Route::post('kesepakatan/{agreement}/evaluasi-kandidat', [CandidateEvaluationController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.evaluasi.store');

    // PBI-40: UMKM melihat rata-rata penilaian dan evaluasi yang diterima dari kandidat
    Route::get('riwayat', [RatingSummaryController::class, 'umkmIndex'])->name('riwayat.index');

    // PBI-34: UMKM mencatat pembayaran termin beserta bukti transfer
    Route::get('pembayaran', [PaymentController::class, 'menu'])->name('pembayaran.index');
    Route::get('kesepakatan/{agreement}/pembayaran', [PaymentController::class, 'index'])
        ->whereNumber('agreement')
        ->name('kesepakatan.pembayaran.index');
    Route::post('kesepakatan/{agreement}/pembayaran', [PaymentController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.pembayaran.store');

    // PBI-27: UMKM mengajukan pembatalan kesepakatan aktif
    Route::post('kesepakatan/{agreement}/pembatalan', [AgreementCancellationController::class, 'store'])
        ->whereNumber('agreement')
        ->name('kesepakatan.pembatalan.store');

    // PBI-28: UMKM menanggapi permintaan pembatalan dari kandidat (per pengajuan)
    Route::get('kesepakatan/{agreement}/pembatalan/{cancellation}', [AgreementCancellationController::class, 'show'])
        ->whereNumber(['agreement', 'cancellation'])
        ->name('kesepakatan.pembatalan.show');

    Route::post('kesepakatan/{agreement}/pembatalan/{cancellation}/tanggapan', [AgreementCancellationController::class, 'respond'])
        ->whereNumber(['agreement', 'cancellation'])
        ->name('kesepakatan.pembatalan.respond');
});

// Middleware untuk admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('data-master', [MasterDataController::class, 'index'])->name('master.index');
    Route::post('data-master/kategori', [MasterDataController::class, 'storeCategory'])->name('master.categories.store');
    Route::put('data-master/kategori/{category}', [MasterDataController::class, 'updateCategory'])->name('master.categories.update');
    Route::patch('data-master/kategori/{category}/status', [MasterDataController::class, 'toggleCategory'])->name('master.categories.toggle');

    // PBI-07: keterampilan
    Route::post('data-master/keterampilan', [MasterDataController::class, 'storeSkill'])->name('master.skills.store');
    Route::put('data-master/keterampilan/{skill}', [MasterDataController::class, 'updateSkill'])->name('master.skills.update');
    Route::patch('data-master/keterampilan/{skill}/status', [MasterDataController::class, 'toggleSkill'])->name('master.skills.toggle');

    // PBI-12 & verifikasi UMKM
    Route::get('moderasi-proyek', [ProjectModerationController::class, 'index'])->name('moderasi.index');
    Route::post('moderasi-proyek/{project}', [ProjectModerationController::class, 'decide'])->name('moderasi.decide');
    Route::get('verifikasi', [UmkmVerificationController::class, 'index'])->name('verifikasi.index');
    Route::get('verifikasi/{profile}', [UmkmVerificationController::class, 'show'])
        ->whereNumber('profile')
        ->name('verifikasi.show');
    Route::post('verifikasi/{profile}/keputusan', [UmkmVerificationController::class, 'decide'])
        ->whereNumber('profile')
        ->name('verifikasi.decide');
});

if (app()->environment(['local', 'dusk.local']) && file_exists(base_path('routes/dev.php'))) {
    require base_path('routes/dev.php');
}