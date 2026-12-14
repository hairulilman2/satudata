<?php

use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCollectionPeriodController;
use App\Http\Controllers\Admin\AdminCollectionTaskExtensionController;
use App\Http\Controllers\Admin\AdminDataMasterController;
use App\Http\Controllers\Admin\AdminDataStatisticsController;
use App\Http\Controllers\Admin\AdminOrganizationController;
use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminRecommendationController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminStatisticalSubmissionController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\ArController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\Operator\OperatorActivityLogController;
use App\Http\Controllers\Operator\OperatorCollectionTaskController;
use App\Http\Controllers\Operator\OperatorDataStatisticsController;
use App\Http\Controllers\Operator\OperatorPageController;
use App\Http\Controllers\Operator\OperatorProfileController;
use App\Http\Controllers\Operator\OperatorRecommendationController;
use App\Http\Controllers\Operator\OperatorStatisticalSubmissionController;
use App\Http\Controllers\Operator\OperatorStatisticalSubmissionDetailController;
use App\Http\Controllers\Operator\OperatorStatisticalTemplateController;
use App\Http\Controllers\OrganisasiController;
use App\Http\Controllers\PortalDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dataset', [DatasetController::class, 'index'])->name('dataset');
Route::get('/dataset/{dataMasterId}', [DatasetController::class, 'show'])
    ->whereNumber('dataMasterId')
    ->name('dataset.show');
Route::get('/organisasi', [OrganisasiController::class, 'index'])->name('organisasi');

Route::prefix('ar')->name('ar.')->middleware('throttle:60,1')->group(function (): void {
    Route::get('/', [ArController::class, 'index'])->name('index');
    Route::get('/peta', [ArController::class, 'map'])->name('map');
    Route::get('/wilayah/{code}', [ArController::class, 'region'])
        ->where('code', '[0-9]{2}\.[0-9]{2}')
        ->name('region');
    Route::get('/dataset/{dataMasterId}', [ArController::class, 'dataset'])
        ->whereNumber('dataMasterId')
        ->name('dataset');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/admin/logout', [AuthController::class, 'logoutAdmin'])->middleware(['auth', 'role:admin'])->name('admin.logout');
Route::post('/operator/logout', [AuthController::class, 'logoutOperator'])->middleware(['auth', 'role:operator'])->name('operator.logout');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');

Route::middleware(['auth', 'portal.access'])->group(function (): void {
    Route::get('/admin/profile', [AdminProfileController::class, 'edit'])
        ->middleware('role:admin')
        ->name('admin.profile.edit');

    Route::put('/admin/profile', [AdminProfileController::class, 'update'])
        ->middleware('role:admin')
        ->name('admin.profile.update');

    Route::get('/admin/dashboard', [PortalDashboardController::class, 'admin'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/rekomendasi', [AdminRecommendationController::class, 'index'])
            ->name('admin.recommendations.index');
        Route::post('/admin/rekomendasi/{recommendationRequest}/review', [AdminRecommendationController::class, 'review'])
            ->whereNumber('recommendationRequest')
            ->name('admin.recommendations.review');

        Route::get('/admin/log-aktivitas', [AdminActivityLogController::class, 'index'])
            ->name('admin.activity-logs.index');

        Route::get('/admin/pengguna', [AdminUserController::class, 'index'])
            ->name('admin.users.index');
        Route::post('/admin/pengguna', [AdminUserController::class, 'store'])
            ->name('admin.users.store');
        Route::patch('/admin/pengguna/{user}/status', [AdminUserController::class, 'updateStatus'])
            ->whereNumber('user')
            ->name('admin.users.status');

        Route::get('/admin/halaman/{page}', AdminPageController::class)
            ->whereIn('page', array_keys(AdminPageController::PAGES))
            ->name('admin.pages.show');
        Route::get('/admin/laporan/{report}/{format}', [AdminReportController::class, 'export'])
            ->whereIn('report', array_keys(AdminReportController::REPORTS))
            ->whereIn('format', ['pdf', 'csv'])
            ->name('admin.reports.export');

        Route::get('/admin/data-induk/cari-kode', [AdminDataMasterController::class, 'lookupByCode'])
            ->name('admin.data-masters.lookup');
        Route::get('/admin/data-induk', [AdminDataMasterController::class, 'index'])
            ->name('admin.data-masters.index');
        Route::post('/admin/data-induk', [AdminDataMasterController::class, 'store'])
            ->name('admin.data-masters.store');
        Route::patch('/admin/data-induk/{dataMaster}', [AdminDataMasterController::class, 'update'])
            ->whereNumber('dataMaster')
            ->name('admin.data-masters.update');
        Route::delete('/admin/data-induk/{dataMaster}', [AdminDataMasterController::class, 'destroy'])
            ->whereNumber('dataMaster')
            ->name('admin.data-masters.destroy');
        Route::patch('/admin/data-induk/{dataMaster}/opd-ditugaskan', [AdminDataMasterController::class, 'updateAssignments'])
            ->whereNumber('dataMaster')
            ->name('admin.data-masters.assignments');
        Route::get('/admin/periode-pengumpulan', [AdminCollectionPeriodController::class, 'index'])
            ->name('admin.collection-periods.index');
        Route::post('/admin/periode-pengumpulan', [AdminCollectionPeriodController::class, 'store'])
            ->name('admin.collection-periods.store');
        Route::patch('/admin/periode-pengumpulan/{period}', [AdminCollectionPeriodController::class, 'update'])
            ->whereNumber('period')
            ->name('admin.collection-periods.update');
        Route::delete('/admin/periode-pengumpulan/{period}', [AdminCollectionPeriodController::class, 'destroy'])
            ->whereNumber('period')
            ->name('admin.collection-periods.destroy');
        Route::get('/admin/data-statistik', [AdminDataStatisticsController::class, 'index'])
            ->name('admin.data-statistics.index');
        Route::get('/admin/data-statistik/{submission}/unduh', [AdminStatisticalSubmissionController::class, 'download'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.download');
        Route::get('/admin/data-statistik/{submission}/unduh-excel', [AdminStatisticalSubmissionController::class, 'exportExcel'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.excel');
        Route::get('/admin/data-statistik/{submission}/unduh-pdf', [AdminStatisticalSubmissionController::class, 'exportPdf'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.pdf');
        Route::get('/admin/data-statistik/{submission}/tinjau', [AdminStatisticalSubmissionController::class, 'showReview'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.review.show');
        Route::get('/admin/data-statistik/{submission}/verifikasi-blockchain', [AdminStatisticalSubmissionController::class, 'verifyBlockchain'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.verify');
        Route::post('/admin/data-statistik/{submission}/tinjau', [AdminStatisticalSubmissionController::class, 'review'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.review');
        Route::post('/admin/data-statistik/{submission}/publikasi', [AdminStatisticalSubmissionController::class, 'publication'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.publication');
        Route::post('/admin/data-statistik/{submission}/dibuka', [AdminStatisticalSubmissionController::class, 'markOpened'])
            ->whereNumber('submission')
            ->name('admin.data-statistics.opened');
        Route::post('/admin/data-statistik/tugas/{task}/tambahan-waktu', [AdminCollectionTaskExtensionController::class, 'extend'])
            ->whereNumber('task')
            ->name('admin.data-statistics.extension');

        Route::resource('admin/perangkat-daerah', AdminOrganizationController::class)
            ->parameters(['perangkat-daerah' => 'organization'])
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('admin.organizations');

        // Kategori (CRUD API used by the admin Kategori page)
        Route::get('admin/kategori/check-code', [AdminCategoryController::class, 'checkCode'])
            ->name('admin.categories.check-code');
        Route::resource('admin/kategori', AdminCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('admin.categories');
    });

    Route::middleware('role:operator')->group(function (): void {
        Route::get('/operator/profil', [OperatorProfileController::class, 'edit'])
            ->name('operator.profile.edit');
        Route::put('/operator/profil', [OperatorProfileController::class, 'update'])
            ->name('operator.profile.update');

        Route::middleware('operator.profile.complete')->group(function (): void {
            Route::get('/operator/dashboard', [PortalDashboardController::class, 'operator'])
                ->name('operator.dashboard');

            Route::get('/operator/log-aktivitas', [OperatorActivityLogController::class, 'index'])
                ->name('operator.activity-logs.index');

            Route::get('/operator/tugas-pengumpulan', [OperatorCollectionTaskController::class, 'index'])
                ->name('operator.collection-tasks.index');

            Route::get('/operator/data-statistik', [OperatorDataStatisticsController::class, 'index'])
                ->name('operator.data-statistics.index');
            Route::get('/operator/rekomendasi', [OperatorRecommendationController::class, 'index'])
                ->name('operator.recommendations.index');
            Route::post('/operator/rekomendasi', [OperatorRecommendationController::class, 'store'])
                ->name('operator.recommendations.store');
            Route::get('/operator/data-statistik/{task}', [OperatorStatisticalSubmissionDetailController::class, 'show'])
                ->whereNumber('task')
                ->name('operator.data-statistics.show');
            Route::get('/operator/data-statistik/{task}/verifikasi-blockchain', [OperatorStatisticalSubmissionDetailController::class, 'verifyBlockchain'])
                ->whereNumber('task')
                ->name('operator.data-statistics.verify');
            Route::get('/operator/data-statistik/{task}/template', [OperatorStatisticalTemplateController::class, 'show'])
                ->whereNumber('task')
                ->name('operator.data-statistics.template');
            Route::post('/operator/data-statistik/{task}', [OperatorStatisticalSubmissionController::class, 'store'])
                ->whereNumber('task')
                ->name('operator.data-statistics.store');
            Route::post('/operator/data-statistik/{task}/tarik-kembali', [OperatorStatisticalSubmissionController::class, 'withdraw'])
                ->whereNumber('task')
                ->name('operator.data-statistics.withdraw');
            Route::get('/operator/halaman/{page}', OperatorPageController::class)
                ->whereIn('page', array_keys(OperatorPageController::PAGES))
                ->name('operator.pages.show');
        });
    });
});
