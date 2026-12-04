<?php

use App\Http\Controllers\Api\DocumentationController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PublicDonationController;
use App\Http\Controllers\Web\AssistanceApplicationController;
use App\Http\Controllers\Web\AssistanceDistributionController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BeneficiaryController;
use App\Http\Controllers\Web\BeneficiaryPortalController;
use App\Http\Controllers\Web\ComplaintController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DonationController;
use App\Http\Controllers\Web\DonationProgramController;
use App\Http\Controllers\Web\DonorController;
use App\Http\Controllers\Web\DonorPortalController;
use App\Http\Controllers\Web\ExpenseController;
use App\Http\Controllers\Web\FinanceController;
use App\Http\Controllers\Web\OrganizationController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\SurveyAssessmentController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Public Portal & Authentication
|--------------------------------------------------------------------------
| Rute web frontend SocialCare menggunakan Blade, Livewire, Alpine.js,
| dan Tailwind CSS, terhubung ke database MySQL.
*/

// 1. RUTE PUBLIK
Route::get('/', [HomeController::class, 'index'])->name('home');

// Katalog & Rincian Program Donasi
Route::get('/programs', [PublicDonationController::class, 'programs'])->name('public.programs');
Route::get('/programs/{slug}', [PublicDonationController::class, 'programDetail'])->name('public.programs.show');

// Alur Donasi Publik & Pembayaran Realtime (Payment Gateway)
Route::get('/donate/{slug}', [PublicDonationController::class, 'checkoutForm'])->name('public.donations.checkout');
Route::post('/donate/{slug}', [PublicDonationController::class, 'processCheckout'])
    ->name('public.donations.checkout.process')
    ->middleware('throttle:donations-limiter');
Route::get('/donations/{code}/pay', [PublicDonationController::class, 'paymentScreen'])->name('public.donations.pay');
Route::get('/donations/{code}/success', [PublicDonationController::class, 'paymentSuccess'])->name('public.donations.success');

// Dokumentasi Resmi REST API
Route::get('/docs/api', [DocumentationController::class, 'index'])->name('api.docs');
Route::get('/api/documentation', [DocumentationController::class, 'index'])->name('api.documentation');

// Layanan Pengaduan & Aspirasi Publik
Route::get('/complaints', [ComplaintController::class, 'publicCreate'])->name('public.complaints.create');
Route::post('/complaints', [ComplaintController::class, 'publicStore'])
    ->name('public.complaints.store')
    ->middleware('throttle:complaints-limiter');
Route::get('/complaints/track', [ComplaintController::class, 'publicTrack'])->name('public.complaints.track');

Route::get('/transparency', function () {
    return view('welcome');
})->name('public.transparency');

Route::get('/about', function () {
    return view('welcome');
})->name('public.about');

Route::get('/contact', function () {
    return view('welcome');
})->name('public.contact');

// PWA Offline Fallback Page, Manifest, & Service Worker
Route::get('/offline', function () {
    return view('offline');
})->name('offline');

Route::get('/manifest.json', function () {
    return response(file_get_contents(public_path('manifest.json')), 200, [
        'Content-Type' => 'application/json',
    ]);
})->name('pwa.manifest');

Route::get('/sw.js', function () {
    return response(file_get_contents(public_path('sw.js')), 200, [
        'Content-Type' => 'application/javascript',
    ]);
})->name('pwa.sw');

// 2. RUTE GUEST (AUTENTIKASI & PEMULIHAN KATA SANDI)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-limiter');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-limiter');

    // Alur Pemulihan Kata Sandi (Lupa Password)
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])
        ->name('password.email')
        ->middleware('throttle:auth-limiter');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->name('password.update')
        ->middleware('throttle:auth-limiter');
});

// 3. RUTE TERAUTENTIKASI (SESSION WEB GUARD)
Route::middleware('auth:web')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Modul Profil Pengguna & Pengaturan Akun (Tahap 28)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/settings', [ProfileController::class, 'edit'])->name('profile.settings');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update')
        ->middleware('throttle:auth-limiter');

    // Layanan Portal Donatur (Riwayat Donasi Saya)
    Route::get('/donor/donations', [DonorPortalController::class, 'index'])->name('donor.donations.index');

    // Layanan Portal Penerima Bantuan (Pengajuan Saya & Form Bantuan)
    Route::get('/beneficiary/applications', [BeneficiaryPortalController::class, 'applications'])->name('beneficiary.applications.index');
    Route::get('/beneficiary/apply', [BeneficiaryPortalController::class, 'applyForm'])->name('beneficiary.apply');
    Route::post('/beneficiary/apply', [BeneficiaryPortalController::class, 'applySubmit'])
        ->name('beneficiary.apply.store')
        ->middleware('throttle:donations-limiter');

    // Administrasi: Manajemen Pengguna & Staf
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');

    // Administrasi: Hak Akses Role & Permissions
    Route::get('/admin/roles', [RoleController::class, 'index'])->name('admin.roles.index');

    // Modul Donasi (Uang & Barang)
    Route::get('/admin/donations', [DonationController::class, 'moneyIndex'])->name('admin.donations.index');
    Route::get('/admin/donations/money', [DonationController::class, 'moneyIndex'])->name('admin.donations.money');
    Route::get('/admin/donations/goods', [DonationController::class, 'goodsIndex'])->name('admin.donations.goods');

    // Modul Donatur
    Route::get('/admin/donors', [DonorController::class, 'index'])->name('admin.donors.index');
    Route::get('/admin/donors/{donor}', [DonorController::class, 'show'])->name('admin.donors.show');

    // Modul Penerima Manfaat (Mustahik)
    Route::get('/admin/beneficiaries', [BeneficiaryController::class, 'index'])->name('admin.beneficiaries.index');
    Route::get('/admin/beneficiaries/{beneficiary}', [BeneficiaryController::class, 'show'])->name('admin.beneficiaries.show');

    // Modul Permohonan Bantuan Sosial (Tahap 21)
    Route::get('/admin/applications', [AssistanceApplicationController::class, 'index'])->name('admin.applications.index');
    Route::get('/admin/applications/{application}', [AssistanceApplicationController::class, 'show'])->name('admin.applications.show');
    Route::post('/admin/applications/{application}/review', [AssistanceApplicationController::class, 'review'])->name('admin.applications.review');

    // Modul Survei Lapangan & Penilaian Kelayakan (Tahap 22)
    Route::get('/admin/surveys', [SurveyAssessmentController::class, 'index'])->name('admin.surveys.index');
    Route::get('/admin/surveys/{survey}', [SurveyAssessmentController::class, 'show'])->name('admin.surveys.show');
    Route::post('/admin/applications/{application}/surveys', [SurveyAssessmentController::class, 'storeSurvey'])->name('admin.applications.surveys.store');
    Route::post('/admin/applications/{application}/assessments', [SurveyAssessmentController::class, 'storeAssessment'])->name('admin.applications.assessments.store');

    // Modul Penyaluran Bantuan Sosial (Tahap 23 & 24)
    Route::get('/admin/distributions', [AssistanceDistributionController::class, 'index'])->name('admin.distributions.index');
    Route::get('/admin/distributions/{distribution}', [AssistanceDistributionController::class, 'show'])->name('admin.distributions.show');
    Route::get('/admin/distributions/{distribution}/bast', [AssistanceDistributionController::class, 'bast'])->name('admin.distributions.bast');
    Route::post('/admin/applications/{application}/distributions', [AssistanceDistributionController::class, 'store'])->name('admin.applications.distributions.store');
    Route::post('/admin/distributions/{distribution}/status', [AssistanceDistributionController::class, 'updateStatus'])->name('admin.distributions.update_status');

    // Modul Transparansi & Pelaporan Keuangan (Tahap 25)
    Route::get('/admin/finances', [FinanceController::class, 'index'])->name('admin.finances.index');
    Route::get('/admin/finance', [FinanceController::class, 'index'])->name('admin.finance.index');
    Route::get('/admin/finances/export/cash-flow', [FinanceController::class, 'exportCashFlow'])->name('admin.finances.export.cashflow');
    Route::post('/admin/finances/allocations', [FinanceController::class, 'storeAllocation'])->name('admin.finances.allocations.store');

    // Modul Pengeluaran Operasional & Buku Kas (Tahap 26)
    Route::get('/admin/expenses', [ExpenseController::class, 'index'])->name('admin.expenses.index');
    Route::get('/admin/expenses/{expense}', [ExpenseController::class, 'show'])->name('admin.expenses.show');
    Route::post('/admin/expenses', [ExpenseController::class, 'store'])->name('admin.expenses.store');
    Route::post('/admin/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('admin.expenses.approve');
    Route::delete('/admin/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('admin.expenses.destroy');

    // Modul Transparansi & Pelaporan Akuntabilitas (Tahap 27)
    Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/admin/reports/export/donations', [ReportController::class, 'exportDonations'])->name('admin.reports.export.donations');
    Route::get('/admin/reports/export/distributions', [ReportController::class, 'exportDistributions'])->name('admin.reports.export.distributions');
    Route::get('/admin/reports/export/expenses', [ReportController::class, 'exportExpenses'])->name('admin.reports.export.expenses');
    Route::get('/admin/reports/export/cash-flow', [ReportController::class, 'exportCashFlow'])->name('admin.reports.export.cashflow');
    Route::get('/admin/reports/print', [ReportController::class, 'printReport'])->name('admin.reports.print');

    // Modul Layanan Pengaduan & Aspirasi Publik
    Route::get('/admin/complaints', [ComplaintController::class, 'index'])->name('admin.complaints.index');
    Route::get('/admin/complaints/{complaint}', [ComplaintController::class, 'show'])->name('admin.complaints.show');
    Route::post('/admin/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('admin.complaints.update_status');

    // Modul Audit Trail & Jejak Aktivitas Sistem (Tahap 27)
    Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    Route::get('/admin/audit-logs/{activityLog}', [AuditLogController::class, 'show'])->name('admin.audit-logs.show');

    Route::get('/admin/programs', [DonationProgramController::class, 'index'])->name('admin.programs.index');
    Route::get('/admin/programs/create', [DonationProgramController::class, 'create'])->name('admin.programs.create');
    Route::post('/admin/programs', [DonationProgramController::class, 'store'])->name('admin.programs.store');
    Route::get('/admin/programs/{program}', [DonationProgramController::class, 'show'])->name('admin.programs.show');
    Route::get('/admin/programs/{program}/edit', [DonationProgramController::class, 'edit'])->name('admin.programs.edit');
    Route::put('/admin/programs/{program}', [DonationProgramController::class, 'update'])->name('admin.programs.update');
    Route::get('/admin/organizations', [OrganizationController::class, 'index'])->name('admin.organizations.index');
    Route::get('/admin/organizations/create', [OrganizationController::class, 'create'])->name('admin.organizations.create');
    Route::post('/admin/organizations', [OrganizationController::class, 'store'])->name('admin.organizations.store');
    Route::get('/admin/organizations/{organization}', [OrganizationController::class, 'show'])->name('admin.organizations.show');
    Route::get('/admin/organizations/{organization}/settings', [OrganizationController::class, 'settings'])->name('admin.organizations.settings');
    Route::put('/admin/organizations/{organization}', [OrganizationController::class, 'update'])->name('admin.organizations.update');
    Route::put('/admin/organizations/{organization}/settings', [OrganizationController::class, 'updateSettings'])->name('admin.organizations.settings.update');
});
