<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InternalController;
use App\Http\Controllers\Api\V1\PendaftaranPresensiSertifikatController;
use App\Http\Controllers\Api\V1\PublicController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Auth
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('api.auth')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Manajemen 1: Internal (Role Utama + Sub Role Switch Mode)
        Route::prefix('internal')->group(function (): void {
            Route::get('/dashboard', [InternalController::class, 'dashboard']);

            Route::get('/users', [InternalController::class, 'users']);
            Route::post('/users', [InternalController::class, 'storeUser']);
            Route::put('/users/{id}', [InternalController::class, 'updateUser']);
            Route::patch('/users/{id}/deactivate', [InternalController::class, 'deactivateUser']);
            Route::patch('/users/{id}/activate', [InternalController::class, 'activateUser']);

            Route::get('/kejuruans', [InternalController::class, 'kejuruans']);
            Route::post('/kejuruans', [InternalController::class, 'storeKejuruan']);

            Route::get('/skknis', [InternalController::class, 'skknis']);
            Route::get('/skknis/template-unit', [InternalController::class, 'downloadUnitTemplate']);
            Route::get('/skknis/{id}', [InternalController::class, 'showSkkni']);
            Route::post('/skknis', [InternalController::class, 'storeSkkni']);
            Route::put('/skknis/{id}', [InternalController::class, 'updateSkkni']);
            Route::post('/skknis/{id}/units', [InternalController::class, 'storeUnitKompetensi']);
            Route::get('/units/{id}', [InternalController::class, 'showUnitKompetensi']);
            Route::put('/units/{id}', [InternalController::class, 'updateUnitKompetensi']);
            Route::delete('/units/{id}', [InternalController::class, 'destroyUnitKompetensi']);
            Route::put('/units/{id}/elemen', [InternalController::class, 'updateElemenKompetensi']);

            Route::get('/pelatihans', [InternalController::class, 'pelatihans']);
            Route::post('/pelatihans', [InternalController::class, 'storePelatihan']);
            Route::patch('/pelatihans/{id}/status', [InternalController::class, 'updatePelatihanStatus']);
            Route::patch('/pelatihans/{id}/detail', [InternalController::class, 'updatePelatihanDetail']);
            Route::post('/pelatihans/{id}/assign', [InternalController::class, 'assignRoleOnPelatihan']);
            Route::post('/pelatihans/{id}/siswa', [InternalController::class, 'storeSiswa']);
            Route::post('/pelatihans/{id}/kurikulum', [InternalController::class, 'storeKurikulum']);
            Route::post('/pelatihans/{id}/jadwal', [InternalController::class, 'storeJadwal']);
            Route::post('/pelatihans/{id}/bahan', [InternalController::class, 'storeBahan']);
            Route::get('/pelatihans/{id}/workspace', [InternalController::class, 'pelatihanWorkspace']);

            Route::get('/pelatihans/{id}/penilaian-kuk', [InternalController::class, 'getPenilaianKuk']);
            Route::post('/pelatihans/{id}/penilaian-kuk', [InternalController::class, 'savePenilaianKuk']);
            Route::patch('/kurikulum/{id}/laporan-mengajar', [InternalController::class, 'updateLaporanMengajar']);

            Route::get('/siswa', [InternalController::class, 'siswa']);
            Route::get('/penugasan', [InternalController::class, 'penugasan']);
            Route::get('/audit-logs', [InternalController::class, 'auditLogs']);

            // Modul Pendaftaran, Presensi, dan Sertifikat
            Route::get('/pendaftaran', [PendaftaranPresensiSertifikatController::class, 'indexPendaftaran']);
            Route::patch('/pendaftaran/{id}/status', [PendaftaranPresensiSertifikatController::class, 'updatePendaftaranStatus']);
            Route::get('/pelatihans/{id}/presensi', [PendaftaranPresensiSertifikatController::class, 'indexPresensi']);
            Route::post('/pelatihans/{id}/presensi', [PendaftaranPresensiSertifikatController::class, 'storePresensi']);
            Route::get('/pelatihans/{id}/sertifikat', [PendaftaranPresensiSertifikatController::class, 'indexSertifikat']);
            Route::post('/pelatihans/{id}/sertifikat', [PendaftaranPresensiSertifikatController::class, 'storeSertifikat']);
            Route::patch('/sertifikat/{id}/revoke', [PendaftaranPresensiSertifikatController::class, 'revokeSertifikat']);
        });
    });

    // Manajemen 2: Khalayak Umum (Publik)
    Route::prefix('public')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'publicRegister']);
        Route::post('/auth/login', [AuthController::class, 'login']);

        Route::get('/summary', [PublicController::class, 'summary']);
        Route::get('/kejuruans', [PublicController::class, 'kejuruans']);
        Route::get('/skknis', [PublicController::class, 'skknis']);
        Route::get('/skknis/{id}', [PublicController::class, 'skkniDetail']);
        Route::get('/instrukturs', [PublicController::class, 'instrukturs']);
        Route::get('/pelatihans', [PublicController::class, 'pelatihans']);
        Route::get('/pelatihans/{id}', [PublicController::class, 'pelatihanDetail']);
        Route::get('/pendaftaran/status', [PublicController::class, 'pendaftaranStatus']);
        Route::get('/sertifikat/verify/{nomor}', [PendaftaranPresensiSertifikatController::class, 'publicVerifySertifikat'])->where('nomor', '.*');

        Route::middleware('api.auth')->group(function (): void {
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::post('/pendaftaran', [PendaftaranPresensiSertifikatController::class, 'publicStorePendaftaran']);
            Route::get('/pendaftaran/mine', [PendaftaranPresensiSertifikatController::class, 'publicMyPendaftaran']);
        });
    });
});
