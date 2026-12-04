<?php

use App\Http\Controllers\Api\DocumentationController;
use App\Http\Controllers\Api\V1\AdminDonorController;
use App\Http\Controllers\Api\V1\AdminGoodsDonationController;
use App\Http\Controllers\Api\V1\AdminMoneyDonationController;
use App\Http\Controllers\Api\V1\AdminReportController;
use App\Http\Controllers\Api\V1\AssistanceApplicationController;
use App\Http\Controllers\Api\V1\AssistanceDistributionController;
use App\Http\Controllers\Api\V1\AssistanceTypeController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BeneficiaryApplicationController;
use App\Http\Controllers\Api\V1\BeneficiaryController;
use App\Http\Controllers\Api\V1\ComplaintController;
use App\Http\Controllers\Api\V1\DonationCategoryController;
use App\Http\Controllers\Api\V1\DonationProgramController;
use App\Http\Controllers\Api\V1\DonorProfileController;
use App\Http\Controllers\Api\V1\ExpenseCategoryController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\FinancialController;
use App\Http\Controllers\Api\V1\GoodsDonationController;
use App\Http\Controllers\Api\V1\HealthCheckController;
use App\Http\Controllers\Api\V1\ItemCategoryController;
use App\Http\Controllers\Api\V1\MoneyDonationController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\PaymentGatewayController;
use App\Http\Controllers\Api\V1\PublicTransparencyController;
use App\Http\Controllers\Api\V1\RolePermissionController;
use App\Http\Controllers\Api\V1\SurveyAssessmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - SocialCare
|--------------------------------------------------------------------------
| Seluruh endpoint REST API SocialCare didefinisikan di sini dengan versioning.
| Prefix standar: /api/v1/
*/

Route::prefix('v1')->group(function () {

    // --- OpenAPI Specification ---
    Route::get('/openapi.json', [DocumentationController::class, 'json'])->name('api.openapi.json');

    // --- Health Check & Foundation ---
    Route::get('/health', [HealthCheckController::class, 'index'])->name('api.v1.health');
    Route::get('/health/error-simulation', [HealthCheckController::class, 'simulateError'])->name('api.v1.health.error');
    Route::get('/health/business-exception', [HealthCheckController::class, 'simulateBusinessException'])->name('api.v1.health.business-exception');

    // --- Layanan Pengaduan Publik & Tracking ---
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('api.v1.complaints.store');
    Route::get('/complaints/track', [ComplaintController::class, 'track'])->name('api.v1.complaints.track');

    // Email Verification Callback (dibutuhkan nama route verification.verify oleh Laravel Auth)
    Route::get('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->name('verification.verify');

    // --- Authentication (Tahap 5) ---
    Route::prefix('auth')->name('api.v1.auth.')->group(function () {

        // Guest / Public routes (dilindungi Rate Limiter auth-limiter)
        Route::middleware('throttle:auth-limiter')->group(function () {
            Route::post('/register', [AuthController::class, 'register'])->name('register');
            Route::post('/login', [AuthController::class, 'login'])->name('login');
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
            Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');
        });

        // Protected routes (Harus membawa Bearer Token Sanctum)
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
            Route::get('/me', [AuthController::class, 'profile'])->name('me');
            Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
            Route::post('/change-password', [AuthController::class, 'changePassword'])->name('change-password');

            // Token Management
            Route::get('/tokens', [AuthController::class, 'tokens'])->name('tokens.index');
            Route::delete('/tokens/{tokenId}', [AuthController::class, 'revokeToken'])->name('tokens.revoke');

            // Email Verification Notification Resend
            Route::post('/email/verification-notification', [AuthController::class, 'sendVerificationEmail'])->name('verification.send');

            // Role & Permission Management (Tahap 6 & D.1 Dynamic Role Management)
            Route::middleware(['role:Super Admin Platform|Admin Organisasi'])->group(function () {
                Route::get('/roles', [RolePermissionController::class, 'getRoles'])->name('roles.index');
                Route::post('/roles', [RolePermissionController::class, 'storeRole'])->name('roles.store');
                Route::get('/roles/{id}', [RolePermissionController::class, 'showRole'])->name('roles.show');
                Route::put('/roles/{id}', [RolePermissionController::class, 'updateRole'])->name('roles.update');
                Route::delete('/roles/{id}', [RolePermissionController::class, 'destroyRole'])->name('roles.destroy');
                Route::post('/roles/{id}/permissions', [RolePermissionController::class, 'syncRolePermissions'])->name('roles.permissions.sync');

                Route::get('/permissions', [RolePermissionController::class, 'getPermissions'])->name('permissions.index');
                Route::post('/users/{userId}/assign-role', [RolePermissionController::class, 'assignRole'])->name('roles.assign');
                Route::post('/users/{userId}/remove-role', [RolePermissionController::class, 'removeRole'])->name('roles.remove');
            });

            // Role-based Access Test Endpoints
            Route::get('/test/super-admin-only', fn () => response()->json(['success' => true, 'message' => 'Super Admin Access Granted']))->middleware('role:Super Admin Platform');
            Route::get('/test/admin-organisasi-only', fn () => response()->json(['success' => true, 'message' => 'Admin Organisasi Access Granted']))->middleware('role:Admin Organisasi');
            Route::get('/test/petugas-sosial-only', fn () => response()->json(['success' => true, 'message' => 'Petugas Sosial Access Granted']))->middleware('role:Petugas Sosial');
            Route::get('/test/donatur-only', fn () => response()->json(['success' => true, 'message' => 'Donatur Access Granted']))->middleware('role:Donatur');
            Route::get('/test/finance-only', fn () => response()->json(['success' => true, 'message' => 'Finance Access Granted']))->middleware('role:Finance / Bendahara');
            Route::get('/test/auditor-only', fn () => response()->json(['success' => true, 'message' => 'Auditor Access Granted']))->middleware('role:Auditor');
        });
    });

    // --- Multi-Tenant Organization Management (Tahap 7) ---
    Route::middleware('auth:sanctum')->prefix('organizations')->name('api.v1.organizations.')->group(function () {
        // List organisasi (Super Admin melihat semua, Admin Org melihat miliknya)
        Route::get('/', [OrganizationController::class, 'index'])->name('index')
            ->middleware('role:Super Admin Platform|Admin Organisasi|Auditor');

        // Buat organisasi baru (Khusus Super Admin)
        Route::post('/', [OrganizationController::class, 'store'])->name('store')
            ->middleware('role:Super Admin Platform');

        // Operasi dengan batasan tenant (Middleware 'tenant' mencegah cross-organization access)
        Route::middleware(['role:Super Admin Platform|Admin Organisasi', 'tenant'])->group(function () {
            Route::get('/{organization}', [OrganizationController::class, 'show'])->name('show');
            Route::put('/{organization}', [OrganizationController::class, 'update'])->name('update');
            Route::put('/{organization}/settings', [OrganizationController::class, 'updateSettings'])->name('settings.update');
            Route::post('/{organization}/logo', [OrganizationController::class, 'uploadLogo'])->name('logo.upload');
        });

        // Hapus organisasi (Khusus Super Admin)
        Route::delete('/{organization}', [OrganizationController::class, 'destroy'])->name('destroy')
            ->middleware('role:Super Admin Platform');
    });

    // --- Donation Management Public Endpoints (Tahap 9) ---
    Route::prefix('programs')->name('api.v1.programs.')->group(function () {
        Route::get('/', [DonationProgramController::class, 'publicIndex'])->name('public.index');
        Route::get('/{slug}', [DonationProgramController::class, 'publicShow'])->name('public.show');
    });

    // --- Internal Staff / Admin Endpoints (Separation of Duties - SoD & Multi-Role Support) ---
    Route::middleware(['auth:sanctum', 'role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Finance / Bendahara|Verifikator Donasi|Manajer Program|Auditor|Relawan'])->prefix('admin')->name('api.v1.admin.')->group(function () {
        // Kategori Donasi (Admin Organisasi, Super Admin, dan Manajer Program)
        Route::apiResource('donation-categories', DonationCategoryController::class)
            ->middleware('role:Super Admin Platform|Admin Organisasi|Manajer Program');

        // Program Donasi
        Route::prefix('programs')->name('programs.')->group(function () {
            // View programs: seluruh role staf internal & auditor
            Route::get('/', [DonationProgramController::class, 'adminIndex'])->name('index');
            Route::get('/{program}', [DonationProgramController::class, 'show'])->name('show');

            // Pengelolaan program (Super Admin, Admin Org, Manajer Program)
            Route::middleware('role:Super Admin Platform|Admin Organisasi|Manajer Program')->group(function () {
                Route::post('/', [DonationProgramController::class, 'store'])->name('store');
                Route::put('/{program}', [DonationProgramController::class, 'update'])->name('update');
                Route::post('/{program}', [DonationProgramController::class, 'update'])->name('update.post');
                Route::patch('/{program}/publish', [DonationProgramController::class, 'togglePublish'])->name('publish');
                Route::patch('/{program}/status', [DonationProgramController::class, 'updateStatus'])->name('status');
                Route::delete('/{program}', [DonationProgramController::class, 'destroy'])->name('destroy')
                    ->middleware('role:Super Admin Platform|Admin Organisasi');
            });
        });

        // Manajemen Donatur (Super Admin, Admin Org, Finance, Verifikator Donasi, Auditor)
        Route::prefix('donors')->name('donors.')->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Auditor')->group(function () {
            Route::get('/', [AdminDonorController::class, 'index'])->name('index');
            Route::get('/{id}', [AdminDonorController::class, 'show'])->name('show');
        });

        // Transaksi Donasi Uang
        Route::prefix('donations/money')->name('donations.money.')->group(function () {
            Route::get('/', [AdminMoneyDonationController::class, 'index'])->name('index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Auditor');
            Route::get('/{donation}', [AdminMoneyDonationController::class, 'show'])->name('show')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Auditor');
            Route::post('/{donation}/verify', [AdminMoneyDonationController::class, 'verify'])->name('verify')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi');
            Route::post('/{donation}/reject', [AdminMoneyDonationController::class, 'reject'])->name('reject')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi');
        });

        // Kategori Barang Donasi
        Route::apiResource('item-categories', ItemCategoryController::class)
            ->middleware('role:Super Admin Platform|Admin Organisasi|Manajer Program');

        // Transaksi Donasi Barang
        Route::prefix('donations/goods')->name('donations.goods.')->group(function () {
            Route::get('/', [AdminGoodsDonationController::class, 'index'])->name('index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Petugas Sosial|Auditor');
            Route::get('/inventory', [AdminGoodsDonationController::class, 'inventory'])->name('inventory')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Petugas Sosial|Auditor');
            Route::get('/{donation}', [AdminGoodsDonationController::class, 'show'])->name('show')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Petugas Sosial|Auditor');
            Route::post('/{donation}/receive', [AdminGoodsDonationController::class, 'receiveAndVerify'])->name('receive')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Petugas Sosial');
            Route::post('/{donation}/reject', [AdminGoodsDonationController::class, 'reject'])->name('reject')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Verifikator Donasi|Petugas Sosial');
        });

        // Manajemen Penerima Bantuan Sosial
        Route::prefix('beneficiaries')->name('beneficiaries.')->group(function () {
            Route::get('/', [BeneficiaryController::class, 'index'])->name('index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
            Route::get('/{beneficiary}', [BeneficiaryController::class, 'show'])->name('show')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');

            Route::middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial')->group(function () {
                Route::post('/', [BeneficiaryController::class, 'store'])->name('store');
                Route::put('/{beneficiary}', [BeneficiaryController::class, 'update'])->name('update');
                Route::post('/{beneficiary}/assign', [BeneficiaryController::class, 'assignWorker'])->name('assign');
                Route::post('/{beneficiary}/documents', [BeneficiaryController::class, 'uploadDocument'])->name('documents.upload');
                Route::post('/documents/{document}/verify', [BeneficiaryController::class, 'verifyDocument'])->name('documents.verify');
                Route::patch('/{beneficiary}/status', [BeneficiaryController::class, 'updateStatus'])->name('status');
            });

            // Hanya Admin Organisasi dan Super Admin yang berhak menghapus data penerima
            Route::delete('/{beneficiary}', [BeneficiaryController::class, 'destroy'])->name('destroy')
                ->middleware('role:Super Admin Platform|Admin Organisasi');
        });

        // Jenis Bantuan Sosial
        Route::get('assistance-types', [AssistanceTypeController::class, 'index'])->name('assistance-types.index')
            ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
        Route::get('assistance-types/{assistance_type}', [AssistanceTypeController::class, 'show'])->name('assistance-types.show')
            ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
        Route::post('assistance-types', [AssistanceTypeController::class, 'store'])->name('assistance-types.store')
            ->middleware('role:Super Admin Platform|Admin Organisasi');
        Route::put('assistance-types/{assistance_type}', [AssistanceTypeController::class, 'update'])->name('assistance-types.update')
            ->middleware('role:Super Admin Platform|Admin Organisasi');
        Route::delete('assistance-types/{assistance_type}', [AssistanceTypeController::class, 'destroy'])->name('assistance-types.destroy')
            ->middleware('role:Super Admin Platform|Admin Organisasi');

        // Pengajuan Bantuan Sosial
        Route::prefix('assistance-applications')->name('assistance-applications.')->group(function () {
            Route::get('/', [AssistanceApplicationController::class, 'index'])->name('index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
            Route::get('/{application}', [AssistanceApplicationController::class, 'show'])->name('show')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
            Route::get('/{application}/surveys', [SurveyAssessmentController::class, 'listSurveys'])->name('surveys.index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
            Route::get('/{application}/assessments', [SurveyAssessmentController::class, 'listAssessments'])->name('assessments.index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');
            Route::get('/{application}/distributions', [AssistanceDistributionController::class, 'applicationDistributions'])->name('distributions.index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor');

            Route::middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial')->group(function () {
                Route::post('/', [AssistanceApplicationController::class, 'store'])->name('store');
                Route::post('/{application}/review', [AssistanceApplicationController::class, 'review'])->name('review');
                Route::post('/{application}/surveys', [SurveyAssessmentController::class, 'storeSurvey'])->name('surveys.store');
                Route::post('/{application}/assessments', [SurveyAssessmentController::class, 'storeAssessment'])->name('assessments.store');
                Route::post('/{application}/distributions', [AssistanceDistributionController::class, 'store'])->name('distributions.store');
            });
        });

        // Penyaluran Bantuan Sosial
        Route::prefix('assistance-distributions')->name('assistance-distributions.')->group(function () {
            Route::get('/', [AssistanceDistributionController::class, 'index'])->name('index')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor|Relawan');
            Route::get('/{distribution}', [AssistanceDistributionController::class, 'show'])->name('show')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Auditor|Relawan');
            Route::post('/{distribution}/status', [AssistanceDistributionController::class, 'updateStatus'])->name('status')
                ->middleware('role:Super Admin Platform|Admin Organisasi|Petugas Sosial|Relawan');
        });

        // Manajemen Keuangan & Pengeluaran (Separation of Duties: Auditor hanya view, Finance & Admin full kewenangan)
        // 1. Read-only Endpoints Keuangan
        Route::middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Auditor')->group(function () {
            Route::get('expense-categories', [ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
            Route::get('expense-categories/{expense_category}', [ExpenseCategoryController::class, 'show'])->name('expense-categories.show');
            Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('expenses/{expense}', [ExpenseController::class, 'show'])->name('expenses.show');

            Route::prefix('finances')->name('finances.')->group(function () {
                Route::get('/summary', [FinancialController::class, 'summary'])->name('summary');
                Route::get('/transactions', [FinancialController::class, 'transactions'])->name('transactions.index');
                Route::get('/allocations', [FinancialController::class, 'allocations'])->name('allocations.index');
                Route::get('/reconciliation', [FinancialController::class, 'reconciliationPreview'])->name('reconciliation.preview');
            });
        });

        // 2. Write / Approval Mutasi Keuangan (Auditor DILARANG menulis / menyetujui)
        Route::middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara')->group(function () {
            Route::post('expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
            Route::put('expense-categories/{expense_category}', [ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
            Route::delete('expense-categories/{expense_category}', [ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');

            Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::put('expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
            Route::post('expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');

            Route::prefix('finances')->name('finances.')->group(function () {
                Route::post('/transactions', [FinancialController::class, 'recordManualTransaction'])->name('transactions.store');
                Route::post('/allocations', [FinancialController::class, 'createAllocation'])->name('allocations.store');
                Route::post('/reconciliation/commit', [FinancialController::class, 'commitReconciliation'])->name('reconciliation.commit');
            });
        });

        // Layanan Pengaduan & Aspirasi Publik
        Route::prefix('complaints')->name('complaints.')->group(function () {
            Route::get('/', [ComplaintController::class, 'index'])->name('index');
            Route::get('/{complaint}', [ComplaintController::class, 'show'])->name('show');
            Route::post('/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('status');
        });

        // Laporan Berkala & Analitik (Super Admin, Admin Org, Finance, Auditor, Manajer Program)
        Route::prefix('reports')->name('reports.')->middleware('role:Super Admin Platform|Admin Organisasi|Finance / Bendahara|Auditor|Manajer Program')->group(function () {
            Route::get('/cash-flow', [AdminReportController::class, 'cashFlow'])->name('cash-flow');
            Route::get('/donations', [AdminReportController::class, 'donations'])->name('donations');
            Route::get('/distributions', [AdminReportController::class, 'distributions'])->name('distributions');
            Route::get('/expenses', [AdminReportController::class, 'expenses'])->name('expenses');

            // Ekspor Data Terstruktur CSV
            Route::prefix('export')->name('export.')->group(function () {
                Route::get('/cash-flow', [AdminReportController::class, 'exportCashFlow'])->name('cash-flow');
                Route::get('/donations', [AdminReportController::class, 'exportDonations'])->name('donations');
                Route::get('/distributions', [AdminReportController::class, 'exportDistributions'])->name('distributions');
                Route::get('/expenses', [AdminReportController::class, 'exportExpenses'])->name('expenses');
            });
        });

        // Jejak Audit Aktivitas (Super Admin, Admin Organisasi, dan Auditor)
        Route::prefix('audit-logs')->name('audit-logs.')->middleware('role:Super Admin Platform|Admin Organisasi|Auditor')->group(function () {
            Route::get('/', [AuditLogController::class, 'index'])->name('index');
            Route::get('/{activityLog}', [AuditLogController::class, 'show'])->name('show');
        });
    });

    // --- Laporan Transparansi Publik (Tahap 18 - Publik / Tanpa Autentikasi) ---
    Route::prefix('transparency')->name('api.v1.transparency.')->group(function () {
        Route::get('/programs/{slug}', [PublicTransparencyController::class, 'program'])->name('program');
        Route::get('/organizations/{slug}', [PublicTransparencyController::class, 'organization'])->name('organization');
    });

    // --- Money & Goods Donation Public / Guest / Donor Transactions (Tahap 11 & 12 - dilindungi Rate Limiter) ---
    Route::middleware('throttle:donations-limiter')->prefix('donations')->name('api.v1.donations.')->group(function () {
        Route::post('/checkout', [PaymentGatewayController::class, 'checkout'])->name('checkout');
        Route::post('/money', [MoneyDonationController::class, 'store'])->name('money.store');
        Route::post('/goods', [GoodsDonationController::class, 'store'])->name('goods.store');
        Route::get('/{code}', [MoneyDonationController::class, 'show'])->name('show');
        Route::get('/goods/{code}', [GoodsDonationController::class, 'show'])->name('goods.show');
        Route::post('/{code}/payment-proof', [MoneyDonationController::class, 'uploadProof'])->name('payment-proof');
        Route::post('/{code}/delivery', [GoodsDonationController::class, 'updateDelivery'])->name('delivery.update');
    });

    // --- Realtime Payment Gateway Endpoints ---
    Route::prefix('payments')->name('api.v1.payments.')->group(function () {
        Route::post('/webhook', [PaymentGatewayController::class, 'webhook'])
            ->name('webhook')
            ->middleware('throttle:webhook-limiter');
        Route::get('/{reference}/status', [PaymentGatewayController::class, 'status'])
            ->name('status')
            ->middleware('throttle:donations-limiter');
        Route::post('/{reference}/simulate', [PaymentGatewayController::class, 'simulatePay'])
            ->name('simulate')
            ->middleware('throttle:donations-limiter');
    });

    // --- Donor Management Endpoints (Tahap 10) ---
    Route::middleware('auth:sanctum')->prefix('donor')->name('api.v1.donor.')->group(function () {
        Route::get('/profile', [DonorProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [DonorProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/avatar', [DonorProfileController::class, 'uploadAvatar'])->name('profile.avatar');
        Route::get('/history', [DonorProfileController::class, 'history'])->name('history');
        Route::get('/history/{code}', [DonorProfileController::class, 'historyDetail'])->name('history.detail');
    });

    // --- Portal Penerima Bantuan Sosial (Tahap 14 & 16) ---
    Route::middleware(['auth:sanctum', 'role:Penerima Bantuan|Super Admin Platform'])->prefix('beneficiary-portal')->name('api.v1.beneficiary-portal.')->group(function () {
        Route::get('/applications', [BeneficiaryApplicationController::class, 'myApplications'])->name('applications.index');
        Route::post('/applications', [BeneficiaryApplicationController::class, 'submit'])->name('applications.submit');
        Route::get('/applications/{application}/distributions', [BeneficiaryApplicationController::class, 'distributions'])->name('applications.distributions');
    });

    // --- Notifikasi Pengguna (Tahap 19 - Seluruh Pengguna Terautentikasi) ---
    Route::middleware('auth:sanctum')->prefix('notifications')->name('api.v1.notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    });
});
