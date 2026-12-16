<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KejuruanController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\PelatihanController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\PenugasanController;
use App\Http\Controllers\SkkniController;
use App\Http\Controllers\SwitchModeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Root: arahkan ke dashboard jika sudah login, selain itu ke halaman login
Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
})->name('home');

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::post('/mode/active', [SwitchModeController::class, 'activate'])->name('mode.activate');
    Route::post('/mode/normal', [SwitchModeController::class, 'normal'])->name('mode.normal');

    Route::middleware('readonly')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Kejuruan
        Route::get('/kejuruans', [KejuruanController::class, 'index'])->name('kejuruans.index');
        Route::post('/kejuruans', [KejuruanController::class, 'store'])->name('kejuruans.store');
        Route::get('/kejuruans/{kejuruan}/pelatihans', [KejuruanController::class, 'pelatihans'])->name('kejuruans.pelatihans.index');
        Route::put('/kejuruans/{kejuruan}', [KejuruanController::class, 'update'])->name('kejuruans.update');
        Route::delete('/kejuruans/{kejuruan}', [KejuruanController::class, 'destroy'])->name('kejuruans.destroy');

        // SKKNI & Unit Kompetensi
        Route::get('/skknis', [SkkniController::class, 'index'])->name('skknis.index');
        Route::post('/skknis', [SkkniController::class, 'store'])->name('skknis.store');
        Route::get('/skknis/{skkni}', [SkkniController::class, 'show'])->name('skknis.show');
        Route::put('/skknis/{skkni}', [SkkniController::class, 'update'])->name('skknis.update');
        Route::delete('/skknis/{skkni}', [SkkniController::class, 'destroy'])->name('skknis.destroy');
        Route::post('/skknis/{skkni}/unit-kompetensi', [SkkniController::class, 'storeUnitKompetensi'])->name('skknis.units.store');
        Route::get('/unit-kompetensis/template', [SkkniController::class, 'downloadUnitTemplate'])->name('skknis.units.template');
        Route::get('/unit-kompetensis/{unitKompetensi}', [SkkniController::class, 'showUnitKompetensi'])->name('skknis.units.show');
        Route::get('/unit-kompetensis/{unitKompetensi}/elemen/edit', [SkkniController::class, 'editElemenKompetensi'])->name('skknis.units.elemen.edit');
        Route::put('/unit-kompetensis/{unitKompetensi}/elemen', [SkkniController::class, 'updateElemenKompetensi'])->name('skknis.units.elemen.update');
        Route::put('/unit-kompetensis/{unitKompetensi}', [SkkniController::class, 'updateUnitKompetensi'])->name('skknis.units.update');
        Route::delete('/unit-kompetensis/{unitKompetensi}', [SkkniController::class, 'destroyUnitKompetensi'])->name('skknis.units.destroy');

        // Pelatihan Collaborative Workspace
        Route::get('/pelatihans', [PelatihanController::class, 'index'])->name('pelatihans.index');
        Route::get('/pelatihans/create', [PelatihanController::class, 'create'])->name('pelatihans.create');
        Route::post('/pelatihans', [PelatihanController::class, 'store'])->name('pelatihans.store');
        Route::get('/pelatihans/{pelatihan}', [PelatihanController::class, 'show'])->name('pelatihans.show');
        Route::put('/pelatihans/{pelatihan}', [PelatihanController::class, 'update'])->name('pelatihans.update');
        Route::delete('/pelatihans/{pelatihan}', [PelatihanController::class, 'destroy'])->name('pelatihans.destroy');
        Route::post('/pelatihans/{pelatihan}/assign-pj', [PelatihanController::class, 'assignPenanggungJawab'])->name('pelatihans.assign-pj');
        Route::post('/pelatihans/{pelatihan}/penugasans', [PenugasanController::class, 'store'])->name('penugasans.store');
        Route::put('/penugasans/{penugasan}/status', [PenugasanController::class, 'toggleStatus'])->name('penugasans.toggle-status');

        // Kurikulum (Pengelola Pelatihan)
        Route::get('/pelatihans/{pelatihan}/kurikulum/export-pdf', [KurikulumController::class, 'exportPdf'])->name('pelatihans.kurikulums.export-pdf');
        Route::put('/pelatihans/{pelatihan}/kurikulum-info', [KurikulumController::class, 'updateInfo'])->name('pelatihans.kurikulum-info.update');
        Route::post('/pelatihans/{pelatihan}/kurikulums', [KurikulumController::class, 'store'])->name('kurikulums.store');
        Route::put('/kurikulums/{kurikulum}', [KurikulumController::class, 'update'])->name('kurikulums.update');
        Route::delete('/kurikulums/{kurikulum}', [KurikulumController::class, 'destroy'])->name('kurikulums.destroy');

        // Jadwal (Pengelola Pelatihan)
        Route::get('/pelatihans/{pelatihan}/jadwal/export-csv', [JadwalController::class, 'exportCsv'])->name('pelatihans.jadwals.export-csv');
        Route::get('/pelatihans/{pelatihan}/jadwal/export-pdf', [JadwalController::class, 'exportPdf'])->name('pelatihans.jadwals.export-pdf');
        Route::get('/pelatihans/{pelatihan}/laporan-mengajar/export-pdf', [JadwalController::class, 'exportLaporanMengajarPdf'])->name('pelatihans.laporan-mengajar.export-pdf');
        Route::get('/pelatihans/{pelatihan}/matrik/export-pdf', [JadwalController::class, 'exportMatrikPdf'])->name('pelatihans.matrik.export-pdf');
        Route::post('/pelatihans/{pelatihan}/jadwals', [JadwalController::class, 'store'])->name('jadwals.store');
        Route::put('/jadwals/{jadwal}', [JadwalController::class, 'update'])->name('jadwals.update');
        Route::delete('/jadwals/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwals.destroy');

        // List Barang & Logistik (Pengelola Pelatihan)
        Route::get('/pelatihans/{pelatihan}/barang/export-csv', [BarangController::class, 'exportCsv'])->name('pelatihans.barangs.export-csv');
        Route::get('/pelatihans/{pelatihan}/barang/export-pdf', [BarangController::class, 'exportPdf'])->name('pelatihans.barangs.export-pdf');
        Route::get('/pelatihans/{pelatihan}/units/{kurikulum}/barang/export-pdf', [BarangController::class, 'exportUnitPdf'])->name('pelatihans.units.barangs.export-pdf');
        Route::post('/pelatihans/{pelatihan}/barangs', [BarangController::class, 'store'])->name('barangs.store');
        Route::put('/barangs/{barang}', [BarangController::class, 'update'])->name('barangs.update');
        Route::delete('/barangs/{barang}', [BarangController::class, 'destroy'])->name('barangs.destroy');

        // Siswa & Penilaian (Pengelola Pelatihan / Instruktur)
        Route::post('/pelatihans/{pelatihan}/siswas', [PenilaianController::class, 'storeSiswa'])->name('siswas.store');
        Route::put('/siswas/{siswa}', [PenilaianController::class, 'updateSiswa'])->name('siswas.update');
        Route::delete('/siswas/{siswa}', [PenilaianController::class, 'destroySiswa'])->name('siswas.destroy');
        Route::get('/pelatihans/{pelatihan}/unit/{kurikulum}', [PenilaianController::class, 'showUnit'])->name('pelatihans.units.show');
        Route::get('/pelatihans/{pelatihan}/units/{kurikulum}/penilaian/export-pdf', [PenilaianController::class, 'exportUnitPenilaianPdf'])->name('pelatihans.units.penilaian.export-pdf');
        Route::post('/pelatihans/{pelatihan}/unit/{kurikulum}/penilaians', [PenilaianController::class, 'storeUnitPenilaian'])->name('pelatihans.units.penilaians.store');
        Route::post('/pelatihans/{pelatihan}/units/{kurikulum}/penilaian-kuk', [PenilaianController::class, 'storeUnitPenilaianKuk'])->name('pelatihans.units.penilaian-kuk.store');
        Route::post('/siswas/{siswa}/penilaians', [PenilaianController::class, 'storeOrUpdate'])->name('penilaians.store');

        Route::middleware('role:Manajemen,Super Admin')->group(function () {
            Route::get('/manajemen/skkni-all', [SkkniController::class, 'manajemenAll'])->name('manajemen.skkni.all');
        });

        Route::middleware('role:Super Admin')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::put('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        });
    });
});
