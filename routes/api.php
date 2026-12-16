<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InternalController;
use App\Http\Controllers\Api\V1\PendaftaranPresensiSertifikatController;
use App\Http\Controllers\Api\V1\PublicController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Auth
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['api.auth', 'throttle:120,1'])->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Manajemen 1: Internal (Role Utama + Sub Role Switch Mode)
        Route::prefix('internal')->middleware(['api.active-assignment', 'readonly'])->group(function (): void {
            Route::get('/mode', [\App\Http\Controllers\Api\V1\InternalAccessController::class, 'mode']);
            Route::post('/mode/active', [\App\Http\Controllers\Api\V1\InternalAccessController::class, 'activateMode']);
            Route::post('/mode/normal', [\App\Http\Controllers\Api\V1\InternalAccessController::class, 'deactivateMode']);
            Route::get('/abilities', [\App\Http\Controllers\Api\V1\InternalAccessController::class, 'abilities']);

            Route::get('/dashboard', [InternalController::class, 'dashboard']);

            Route::get('/users', [InternalController::class, 'users'])->middleware('api.ability:manage-users');
            Route::post('/users', [InternalController::class, 'storeUser'])->middleware('api.ability:manage-users');
            Route::put('/users/{id}', [InternalController::class, 'updateUser'])->middleware('api.ability:manage-users');
            Route::patch('/users/{id}/deactivate', [InternalController::class, 'deactivateUser'])->middleware('api.ability:manage-users');
            Route::patch('/users/{id}/activate', [InternalController::class, 'activateUser'])->middleware('api.ability:manage-users');

            Route::get('/kejuruans', [InternalController::class, 'kejuruans']);
            Route::post('/kejuruans', [InternalController::class, 'storeKejuruan'])->middleware('api.ability:manage-kejuruan');

            Route::get('/skknis', [InternalController::class, 'skknis']);
            Route::get('/skknis/template-unit', [InternalController::class, 'downloadUnitTemplate'])->middleware('api.ability:manage-skkni');
            Route::get('/skknis/{id}', [InternalController::class, 'showSkkni']);
            Route::post('/skknis', [InternalController::class, 'storeSkkni'])->middleware('api.ability:manage-skkni');
            Route::put('/skknis/{id}', [InternalController::class, 'updateSkkni'])->middleware('api.ability:manage-skkni');
            Route::post('/skknis/{id}/units', [InternalController::class, 'storeUnitKompetensi'])->middleware('api.ability:manage-skkni');
            Route::get('/units/{id}', [InternalController::class, 'showUnitKompetensi']);
            Route::put('/units/{id}', [InternalController::class, 'updateUnitKompetensi'])->middleware('api.ability:manage-skkni');
            Route::delete('/units/{id}', [InternalController::class, 'destroyUnitKompetensi'])->middleware('api.ability:manage-skkni');
            Route::put('/units/{id}/elemen', [InternalController::class, 'updateElemenKompetensi'])->middleware('api.ability:manage-skkni');

            Route::get('/pelatihans', [InternalController::class, 'pelatihans']);
            Route::post('/pelatihans', [InternalController::class, 'storePelatihan'])->middleware('api.ability:create-pelatihan');
            Route::patch('/pelatihans/{id}/status', [InternalController::class, 'updatePelatihanStatus'])->middleware('api.ability:create-pelatihan');
            Route::patch('/pelatihans/{id}/detail', [InternalController::class, 'updatePelatihanDetail'])->middleware('api.ability:edit-identitas-pelatihan');
            Route::post('/pelatihans/{id}/assign', [InternalController::class, 'assignRoleOnPelatihan']);
            Route::post('/pelatihans/{id}/siswa', [InternalController::class, 'storeSiswa'])->middleware('api.ability:kelola-siswa');
            Route::post('/pelatihans/{id}/kurikulum', [InternalController::class, 'storeKurikulum'])->middleware('api.ability:kelola-kurikulum');
            Route::post('/pelatihans/{id}/jadwal', [InternalController::class, 'storeJadwal'])->middleware('api.ability:kelola-jadwal');
            Route::post('/pelatihans/{id}/bahan', [InternalController::class, 'storeBahan'])->middleware('api.ability:kelola-barang');
            Route::get('/pelatihans/{id}/workspace', [InternalController::class, 'pelatihanWorkspace']);

            Route::get('/pelatihans/{id}/penilaian-kuk', [InternalController::class, 'getPenilaianKuk']);
            Route::post('/pelatihans/{id}/penilaian-kuk', [InternalController::class, 'savePenilaianKuk'])->middleware('api.ability:grade-siswa');
            Route::patch('/kurikulum/{id}/laporan-mengajar', [InternalController::class, 'updateLaporanMengajar'])->middleware('api.ability:kelola-kurikulum');

            Route::get('/siswa', [InternalController::class, 'siswa']);
            Route::get('/penugasan', [InternalController::class, 'penugasan']);
            Route::get('/audit-logs', [InternalController::class, 'auditLogs'])->middleware('api.ability:manage-users');

            // Modul Pendaftaran, Presensi, dan Sertifikat
            Route::get('/pendaftaran', [PendaftaranPresensiSertifikatController::class, 'indexPendaftaran'])->middleware('api.ability:kelola-siswa');
            Route::patch('/pendaftaran/{id}/status', [PendaftaranPresensiSertifikatController::class, 'updatePendaftaranStatus'])->middleware('api.ability:kelola-siswa');
            Route::get('/pelatihans/{id}/presensi', [PendaftaranPresensiSertifikatController::class, 'indexPresensi']);
            Route::post('/pelatihans/{id}/presensi', [PendaftaranPresensiSertifikatController::class, 'storePresensi'])->middleware('api.ability:kelola-jadwal');
            Route::get('/pelatihans/{id}/sertifikat', [PendaftaranPresensiSertifikatController::class, 'indexSertifikat']);
            Route::post('/pelatihans/{id}/sertifikat', [PendaftaranPresensiSertifikatController::class, 'storeSertifikat'])->middleware('api.ability:kelola-siswa');
            Route::patch('/sertifikat/{id}/revoke', [PendaftaranPresensiSertifikatController::class, 'revokeSertifikat'])->middleware('api.ability:kelola-siswa');
        });
    });

    // Manajemen 2: Khalayak Umum (Publik)
    Route::prefix('public')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'publicRegister'])->middleware('throttle:10,1');
        Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

        Route::get('/summary', [PublicController::class, 'summary'])->middleware('throttle:120,1');
        Route::get('/kejuruans', [PublicController::class, 'kejuruans'])->middleware('throttle:120,1');
        Route::get('/skknis', [PublicController::class, 'skknis'])->middleware('throttle:120,1');
        Route::get('/skknis/{id}', [PublicController::class, 'skkniDetail'])->middleware('throttle:120,1');
        Route::get('/instrukturs', [PublicController::class, 'instrukturs'])->middleware('throttle:120,1');
        Route::get('/pelatihans', [PublicController::class, 'pelatihans'])->middleware('throttle:120,1');
        Route::get('/pelatihans/{id}', [PublicController::class, 'pelatihanDetail'])->middleware('throttle:120,1');
        Route::get('/pendaftaran/status', [PublicController::class, 'pendaftaranStatus'])->middleware('throttle:60,1');
        Route::get('/sertifikat/verify/{nomor}', [PendaftaranPresensiSertifikatController::class, 'publicVerifySertifikat'])->where('nomor', '.*')->middleware('throttle:60,1');

        Route::middleware(['api.auth', 'throttle:120,1'])->group(function (): void {
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::post('/pendaftaran', [PendaftaranPresensiSertifikatController::class, 'publicStorePendaftaran'])->middleware('throttle:10,1');
            Route::get('/pendaftaran/mine', [PendaftaranPresensiSertifikatController::class, 'publicMyPendaftaran']);
        });
    });
});
