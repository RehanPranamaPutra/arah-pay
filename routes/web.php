<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BulkAttendanceController;
use App\Http\Controllers\CashAdvanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeductionController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\WorkerController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Data Pekerja
    Route::controller(WorkerController::class)->prefix('pekerja')->name('workers.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/template', 'template')->name('template');
        Route::post('/impor', 'importUpload')->name('import');
        Route::get('/impor', 'importShow')->name('import.show');
        Route::post('/impor/simpan', 'importConfirm')->name('import.confirm');
        Route::post('/impor/batal', 'importCancel')->name('import.cancel');
        Route::get('/{worker}/edit', 'edit')->name('edit');
        Route::put('/{worker}', 'update')->name('update');
        Route::delete('/{worker}', 'destroy')->name('destroy');
        Route::patch('/{worker}/aturan-mandor', 'updateGroupRule')->name('group-rule');
    });

    // Presensi & Lembur
    Route::controller(AttendanceController::class)->prefix('presensi')->name('attendances.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/ekspor', 'export')->name('export');
        Route::post('/impor', 'importUpload')->name('import');
        Route::get('/impor', 'importShow')->name('import.show');
        Route::post('/impor/simpan', 'importConfirm')->name('import.confirm');
        Route::post('/impor/batal', 'importCancel')->name('import.cancel');
        Route::get('/harian', 'daily')->name('daily');
        Route::get('/massal', [BulkAttendanceController::class, 'show'])->name('bulk');
        Route::post('/massal', [BulkAttendanceController::class, 'store'])->name('bulk.store');
        Route::get('/rekap', 'recap')->name('recap');
        Route::get('/rekap/excel', 'recapExcel')->name('recap.excel');
        Route::get('/laporan-kerja', 'workReport')->name('work-report');
        Route::get('/laporan-kerja/excel', 'workReportExcel')->name('work-report.excel');
        Route::get('/{attendance}/edit', 'edit')->name('edit');
        Route::put('/{attendance}', 'update')->name('update');
        Route::delete('/{attendance}', 'destroy')->name('destroy');
    });

    // Kasbon & Potongan
    Route::resource('kasbon', CashAdvanceController::class)
        ->only(['index', 'store', 'destroy'])
        ->names('cash-advances')
        ->parameters(['kasbon' => 'cashAdvance']);
    Route::resource('potongan', DeductionController::class)
        ->only(['index', 'store', 'destroy'])
        ->names('deductions')
        ->parameters(['potongan' => 'deduction']);

    // Penggajian & Laporan
    Route::get('/penggajian', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('/penggajian/ekspor', [PayrollController::class, 'export'])->name('payroll.export');
    Route::get('/penggajian/excel', [PayrollController::class, 'exportExcel'])->name('payroll.excel');
    Route::get('/penggajian/slip', [PayslipController::class, 'show'])->name('payroll.slip');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
});
