<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Pegawai\DashboardController as PegawaiDashboard;
use App\Http\Controllers\Admin\PegawaiController;
use App\Http\Controllers\Admin\CutiController;
use App\Http\Controllers\Admin\LaporanPegawaiController;
use App\Http\Controllers\Admin\LaporanCutiController;
use App\Http\Controllers\Admin\LaporanKehadiranController;
// Redirect ke login
Route::get('/', fn () => redirect('/login'));

Route::middleware(['auth', 'auth.session', 'password.changed'])->group(function () {

    // Dashboard otomatis sesuai role
    Route::get('/dashboard', function () {
        return auth()->user()->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('pegawai.dashboard');
    })->name('dashboard');

    Route::middleware(['auth', 'role:admin'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

            // CRUD Pegawai
            Route::resource('/pegawai', PegawaiController::class)->except('destroy');
            Route::patch('/pegawai/{pegawai}/nonaktif', [PegawaiController::class, 'deactivate'])
                ->name('pegawai.deactivate');

            // RESET PASSWORD (perhatikan: TIDAK pakai /admin dan TIDAK pakai admin. lagi)
            Route::post('/pegawai/{pegawai}/reset-password', [PegawaiController::class, 'resetPassword'])
                ->name('pegawai.reset-password');

            // Cuti (admin)
            Route::get('/cuti', [CutiController::class, 'index'])
                ->name('cuti.index');
            Route::get('/cuti/{cuti}', [CutiController::class, 'show'])
                ->name('cuti.show');
            Route::post('/cuti/{cuti}/status', [CutiController::class, 'updateStatus'])
                ->name('cuti.updateStatus');

            // Kehadiran (admin)
            Route::get('/kehadiran', [\App\Http\Controllers\Admin\KehadiranController::class, 'index'])
                ->name('kehadiran.index');
            Route::get('/kehadiran/create', [\App\Http\Controllers\Admin\KehadiranController::class, 'create'])
                ->name('kehadiran.create');
            Route::post('/kehadiran', [\App\Http\Controllers\Admin\KehadiranController::class, 'store'])
                ->name('kehadiran.store');

            // LAPORAN
            Route::get('/laporan/pegawai', [LaporanPegawaiController::class, 'index'])
                ->name('laporan.pegawai');
            Route::get('/laporan/pegawai/cetak', [LaporanPegawaiController::class, 'exportPdf'])
                ->name('laporan.pegawai.pdf');

            // LAPORAN CUTI
            Route::get('/laporan/cuti', [LaporanCutiController::class, 'index'])
                ->name('laporan.cuti');

            Route::get('/laporan/cuti/pdf', [LaporanCutiController::class, 'exportPdf'])
                ->name('laporan.cuti.pdf');

            Route::get('/laporan/kehadiran', [LaporanKehadiranController::class, 'index'])
                ->name('laporan.kehadiran');

            Route::get('/laporan/kehadiran/pdf', [LaporanKehadiranController::class, 'exportPdf'])
                ->name('laporan.kehadiran.pdf');
            });


    // Pegawai
    Route::middleware('role:pegawai')
        ->prefix('pegawai')
        ->name('pegawai.')
        ->group(function () {

            Route::get('/dashboard', [\App\Http\Controllers\Pegawai\DashboardController::class, 'index'])
                ->name('dashboard');

            // Cuti (pegawai)
            Route::get('/cuti', [\App\Http\Controllers\Pegawai\CutiController::class, 'index'])
                ->name('cuti.index');
            Route::get('/cuti/create', [\App\Http\Controllers\Pegawai\CutiController::class, 'create'])
                ->middleware('employee.write')
                ->name('cuti.create');
            Route::post('/cuti', [\App\Http\Controllers\Pegawai\CutiController::class, 'store'])
                ->middleware('employee.write')
                ->name('cuti.store');

            Route::redirect('/profile', '/profile')->name('profile');
        });


    // Profile (bawaan Breeze, boleh dipakai semua role)
    Route::controller(ProfileController::class)
        ->prefix('profile')
        ->name('profile.')
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::patch('/', 'update')->middleware('employee.write')->name('update');
        });
});

require __DIR__.'/auth.php';
