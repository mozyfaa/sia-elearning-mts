<?php

use App\Enums\UserRole;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\PpdbExamAssignmentController;
use App\Http\Controllers\Admin\PpdbExamController;
use App\Http\Controllers\Admin\PpdbExamRequirementController;
use App\Http\Controllers\Admin\PpdbExamResultsController;
use App\Http\Controllers\Admin\PpdbQuotaController;
use App\Http\Controllers\Admin\PpdbTrackController;
use App\Http\Controllers\Admin\PpdbVerificationController;
use App\Http\Controllers\Admin\PpdbWaveController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SchoolProfileController;
use App\Http\Controllers\Admin\SppBillController;
use App\Http\Controllers\Admin\SppPaymentController;
use App\Http\Controllers\Admin\SppTariffController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Guru\ClassroomController as GuruClassroomController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\PpdbRegistrationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\PpdbController as SiswaPpdbController;
use App\Http\Controllers\Siswa\SppController as SiswaSppController;
use App\Http\Middleware\IndonesianAuthMessages;
use App\Models\PpdbRegistration;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal Publik (Bebas Akses Tanpa Login)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/profil', [PublicPortalController::class, 'profile'])->name('profile.school');
Route::get('/berita', [PublicPortalController::class, 'news'])->name('news.index');
Route::get('/berita/{slug}', [PublicPortalController::class, 'newsDetail'])->name('news.detail');
Route::get('/ppdb', [PublicPortalController::class, 'ppdbInfo'])->name('ppdb.info');

// Pendaftaran PPDB Publik (Formulir pendaftaran daring)
Route::get('/ppdb/daftar', [PpdbRegistrationController::class, 'showRegistrationForm'])->middleware('guest')->name('ppdb.register');
Route::post('/ppdb/daftar', [PpdbRegistrationController::class, 'register'])->middleware(['guest', 'throttle:10,1'])->name('ppdb.register.store');

/*
|--------------------------------------------------------------------------
| Unduh / Tinjau Berkas Privat Terproteksi (Siswa Pemilik & Admin)
|--------------------------------------------------------------------------
*/
Route::get('/ppdb/dokumen/{document}', [SiswaPpdbController::class, 'viewDocument'])
    ->middleware(['auth'])
    ->name('siswa.ppdb.view-document');

/*
|--------------------------------------------------------------------------
| Dashboard Central Dispatcher (Redirect Per Role)
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function () {
    return redirect()->route(match (auth()->user()->role) {
        UserRole::SUPERADMIN, UserRole::ADMIN => 'admin.dashboard',
        UserRole::GURU => 'guru.dashboard',
        UserRole::SISWA => 'siswa.dashboard',
    });
})->middleware(['auth'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Profile Akun Breeze Standar
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', IndonesianAuthMessages::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Admin & Superadmin Area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:superadmin,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Berita & Pengumuman
    Route::resource('announcements', AnnouncementController::class)->except(['show']);

    // Master Data Akademik & PPDB
    Route::resource('academic-years', AcademicYearController::class)->only(['index']);
    Route::resource('classrooms', ClassroomController::class)->only(['index']);
    Route::resource('ppdb-waves', PpdbWaveController::class)->parameters(['ppdb-waves' => 'ppdbWave'])->only(['index']);
    Route::resource('ppdb-tracks', PpdbTrackController::class)->only(['index']);
    Route::get('ppdb-quotas', [PpdbQuotaController::class, 'index'])->name('ppdb-quotas.index');
    Route::resource('spp-tariffs', SppTariffController::class)->only(['index']);

    Route::middleware('role:superadmin')->group(function () {
        Route::resource('academic-years', AcademicYearController::class)->except(['index', 'show']);
        Route::patch('academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
        Route::resource('classrooms', ClassroomController::class)->except(['index', 'show']);
        Route::resource('ppdb-waves', PpdbWaveController::class)->parameters(['ppdb-waves' => 'ppdbWave'])->except(['index', 'show']);
        Route::resource('ppdb-tracks', PpdbTrackController::class)->except(['index', 'show']);
        Route::post('ppdb-quotas', [PpdbQuotaController::class, 'update'])->name('ppdb-quotas.update');
        Route::delete('ppdb-quotas/{quota}', [PpdbQuotaController::class, 'destroy'])->name('ppdb-quotas.destroy');
    });
    Route::resource('teachers', TeacherController::class)->except(['show'])->middleware('role:superadmin');

    // Manajemen Santri (Data Hasil Konversi PPDB)
    Route::get('students', [StudentController::class, 'index'])->name('students.index');
    Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
    Route::post('students/{student}/transfer', [StudentController::class, 'transferClassroom'])->name('students.transfer-classroom');
    Route::patch('students/{student}/status', [StudentController::class, 'updateStatus'])->name('students.update-status');

    Route::get('ppdb/exams/assignments', [PpdbExamResultsController::class, 'index'])->name('exams.assignments.index');
    Route::get('ppdb/exams/results', [PpdbExamResultsController::class, 'index'])->name('exams.results.index');
    Route::get('ppdb/exams/results/{assignment}', [PpdbExamResultsController::class, 'show'])->name('exams.results.show');
    Route::get('ppdb/exams/requirements', [PpdbExamRequirementController::class, 'index'])->name('exams.requirements.index');
    Route::post('ppdb/exams/requirements', [PpdbExamRequirementController::class, 'store'])->middleware('role:superadmin')->name('exams.requirements.store');
    Route::put('ppdb/exams/requirements/{requirement}', [PpdbExamRequirementController::class, 'update'])->middleware('role:superadmin')->name('exams.requirements.update');
    Route::prefix('ppdb/exams')->name('exams.')->controller(PpdbExamController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{package}', 'show')->name('show');
        Route::get('/{package}/edit', 'edit')->name('edit');
        Route::put('/{package}', 'update')->name('update');
        Route::post('/{package}/versions', 'createVersion')->name('versions.store');
        Route::get('/{package}/versions/{version}', 'showVersion')->name('versions.show');
        Route::put('/{package}/versions/{version}/duration', 'updateDuration')->name('versions.duration');
        Route::post('/{package}/versions/{version}/publish', 'publish')->name('versions.publish');
        Route::get('/{package}/versions/{version}/questions/create', 'createQuestion')->name('questions.create');
        Route::post('/{package}/versions/{version}/questions', 'storeQuestion')->name('questions.store');
        Route::get('/{package}/versions/{version}/questions/{question}/edit', 'editQuestion')->name('questions.edit');
        Route::put('/{package}/versions/{version}/questions/{question}', 'updateQuestion')->name('questions.update');
        Route::delete('/{package}/versions/{version}/questions/{question}', 'deleteQuestion')->name('questions.destroy');
    });
    // Verifikasi administratif dan keputusan akhir PPDB.
    Route::post('ppdb/registrations/{registration}/exam-assignment', [PpdbExamAssignmentController::class, 'store'])->name('exams.assignments.store');
    Route::get('ppdb/registrations', [PpdbVerificationController::class, 'index'])->name('ppdb.index');
    Route::get('ppdb/registrations/{registration}', [PpdbVerificationController::class, 'show'])->name('ppdb.show');
    Route::get('ppdb/registrations/{registration}/documents/{document}/preview', [PpdbVerificationController::class, 'preview'])->name('ppdb.preview-document');
    Route::patch('ppdb/registrations/{registration}/documents/{document}/approve', [PpdbVerificationController::class, 'approve'])->name('ppdb.approve-document');
    Route::patch('ppdb/registrations/{registration}/documents/{document}/reject', [PpdbVerificationController::class, 'rejectDocument'])->name('ppdb.reject-document');
    Route::patch('ppdb/registrations/{registration}/request-revision', [PpdbVerificationController::class, 'requestRevision'])->name('ppdb.request-revision');
    Route::post('ppdb/registrations/{registration}/accept', [PpdbVerificationController::class, 'accept'])->name('ppdb.accept');
    Route::patch('ppdb/registrations/{registration}/reject', [PpdbVerificationController::class, 'reject'])->name('ppdb.reject');
    Route::get('ppdb', fn () => redirect()->route('admin.ppdb.index', request()->query()));
    Route::get('ppdb/{registration}', fn (PpdbRegistration $registration) => redirect()->route('admin.ppdb.show', $registration))->whereNumber('registration');
    // Modul SPP: Tagihan Bulanan
    Route::get('spp/bills', [SppBillController::class, 'index'])->name('spp-bills.index');
    Route::post('spp/bills/generate-mass', [SppBillController::class, 'generateMass'])->name('spp-bills.generate-mass');
    Route::post('spp/bills/manual', [SppBillController::class, 'storeManual'])->name('spp-bills.store-manual');

    // Modul SPP: Pembayaran & Kwitansi
    Route::get('spp/payments', [SppPaymentController::class, 'index'])->name('spp-payments.index');
    Route::get('spp/payments/create', [SppPaymentController::class, 'create'])->name('spp-payments.create');
    Route::post('spp/payments', [SppPaymentController::class, 'store'])->name('spp-payments.store');
    Route::get('spp/payments/{sppPayment}', [SppPaymentController::class, 'show'])->name('spp-payments.show');
    Route::patch('spp/payments/{sppPayment}/void', [SppPaymentController::class, 'void'])->middleware('role:superadmin')->name('spp-payments.void');
    Route::get('spp/payments/{sppPayment}/receipt', [SppPaymentController::class, 'receipt'])->name('spp-payments.receipt');
    Route::get('spp/payments/{sppPayment}/proof', [SppPaymentController::class, 'proof'])->name('spp-payments.proof');

    // Laporan & Export Excel
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/students', [ReportController::class, 'students'])->name('reports.students');
    Route::get('reports/students/{student}', [ReportController::class, 'student'])->name('reports.student');
    Route::get('reports/students/{student}/export', [ReportController::class, 'student'])->name('reports.student.export');
    Route::get('reports/payments/export', [ReportController::class, 'payments'])->name('reports.payments.export');
    Route::get('reports/arrears/export', [ReportController::class, 'arrears'])->name('reports.arrears.export');
    Route::get('reports/ppdb/export', [ReportController::class, 'ppdb'])->name('reports.ppdb.export');
    Route::get('reports/payments', [ReportController::class, 'payments'])->name('reports.payments');
    Route::get('reports/arrears', [ReportController::class, 'arrears'])->name('reports.arrears');
    Route::get('reports/ppdb', [ReportController::class, 'ppdb'])->name('reports.ppdb');

    // Khusus Superadmin: Tarif SPP, Void Pembayaran, Pengguna Sistem, Profil Sekolah & Galeri
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('spp-tariffs', SppTariffController::class)->except(['index', 'show']);

        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/school-profile', [SchoolProfileController::class, 'edit'])->name('school-profile.edit');
        Route::put('/school-profile', [SchoolProfileController::class, 'update'])->name('school-profile.update');
        Route::resource('gallery', GalleryController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
    });
});

/*
|--------------------------------------------------------------------------
| Guru Area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/', [GuruDashboardController::class, 'index'])->name('dashboard');

    // Rombongan Belajar / Kelas Binaan Guru
    Route::get('classes', [GuruClassroomController::class, 'index'])->name('classes.index');
    Route::get('classes/{classroom}', [GuruClassroomController::class, 'show'])->name('classes.show');
    Route::get('classes/{classroom}/students/{student}', [GuruClassroomController::class, 'studentDetail'])->name('classes.student-detail');
});

/*
|--------------------------------------------------------------------------
| Siswa Area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:siswa'])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/', [SiswaDashboardController::class, 'index'])->name('dashboard');

    // Portal Calon Siswa / Pendaftar PPDB
    Route::prefix('ppdb')->name('ppdb.')->group(function () {
        Route::controller(App\Http\Controllers\Siswa\PpdbExamController::class)->prefix('tes')->name('exam.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{assignment}', 'instructions')->name('instructions');
            Route::post('/{assignment}/mulai', 'start')->name('start');
            Route::get('/{assignment}/kerjakan', 'work')->name('work');
            Route::patch('/{assignment}/jawaban', 'answer')->name('answer');
            Route::post('/{assignment}/kirim', 'submit')->name('submit');
            Route::get('/{assignment}/selesai', 'finished')->name('finished');
        });
        Route::get('/', [SiswaPpdbController::class, 'index'])->name('index');
        Route::get('/proof', [SiswaPpdbController::class, 'proof'])->name('proof');
        Route::get('/biodata', [SiswaPpdbController::class, 'editBiodata'])->name('edit-biodata');
        Route::put('/biodata', [SiswaPpdbController::class, 'updateBiodata'])->name('update-biodata');
        Route::post('/upload', [SiswaPpdbController::class, 'uploadDocument'])->name('upload-document');
        Route::post('/ajukan', [SiswaPpdbController::class, 'submitVerification'])->name('submit-verification');
    });

    // Modul SPP Siswa Aktif (Dibatasi middleware student.active)
    Route::middleware('student.active')->group(function () {
        Route::get('/profil', [SiswaDashboardController::class, 'profile'])->name('profile');

        Route::prefix('spp')->name('spp.')->group(function () {
            Route::get('/', [SiswaSppController::class, 'index'])->name('index');
            Route::get('/riwayat', [SiswaSppController::class, 'history'])->name('history');
            Route::get('/kwitansi/{payment}', [SiswaSppController::class, 'receipt'])->name('receipt');
        });
    });
});

require __DIR__.'/auth.php';
