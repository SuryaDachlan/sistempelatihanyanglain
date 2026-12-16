# Panduan Lengkap Cara Kerja & Alur Kerja API — SIMPEL

Dokumen ini menjelaskan secara menyeluruh arsitektur, mekanisme autentikasi, **Switch Mode (Role & Sub Role)**, alur data end-to-end, integrasi Python Analytics Service, serta cara pengujian API di project **SIMPEL (`sistempelatihanyanglain`)**.

---

## 1. Arsitektur Sistem

Project ini memisahkan **Backend API**, **2 Frontend Terpisah**, dan **Service Analitik Python**:

```mermaid
flowchart LR
    FI["Frontend Internal (React + Axios :5173)"] -->|"Bearer Token + X-Active-Assignment"| API["Laravel Backend API (/api/v1)"]
    FP["Frontend Publik (React + Axios :5174)"] -->|"Public JSON Endpoints"| API
    PM["Postman / Aplikasi Eksternal"] -->|"HTTP JSON"| API
    API -->|"Eloquent / Query Builder"| DB[("MySQL: sistempelatihanyanglain_simpel")]
    FI -->|"GET /analytics/*"| PY["Python FastAPI Analytics (:8001)"]
    PY -->|"PyMySQL + Pandas + Matplotlib/Plotly"| DB
```

- **Backend Laravel**: Menyediakan RESTful API di `routes/api.php` dengan prefix `/api/v1`.
- **Frontend Internal (`frontends/internal`)**: Aplikasi manajemen berbasis role & sub-role menggunakan `axios` ([src/lib/api.js](../frontends/internal/src/lib/api.js)).
- **Frontend Publik (`frontends/public`)**: Portal khalayak umum untuk katalog pelatihan, pendaftaran peserta, dan verifikasi sertifikat menggunakan `axios` ([src/lib/api.js](../frontends/public/src/lib/api.js)).
- **Python Analytics Service (`analytics-service`)**: Service FastAPI untuk mengolah data mentah database menjadi laporan statistik periodik dan grafik Matplotlib/Plotly.

---

## 2. Alur Kerja Autentikasi & Bearer Token

Autentikasi API menggunakan mekanisme **Personal Access Token** berbasis tabel `personal_access_tokens` (SHA-256) tanpa sesi cookie, sehingga aman dan mudah dipakai oleh frontend terpisah maupun Postman/aplikasi eksternal.

```mermaid
sequenceDiagram
    participant C as Client (Frontend / Postman)
    participant A as AuthController
    participant M as ApiTokenAuth Middleware
    participant DB as MySQL

    C->>A: POST /api/v1/auth/login (username, password)
    A->>DB: Cek user & Hash::check(password) & status_aktif
    A->>DB: Simpan sha256(plainToken) ke personal_access_tokens
    A-->>C: 200 OK { token, user, assignments }

    C->>M: GET /api/v1/internal/* (Authorization: Bearer token)
    M->>DB: Cocokkan sha256(token) & cek status_aktif user
    M-->>C: Lanjut ke Controller (atau 401 jika tidak valid/nonaktif)

    C->>A: POST /api/v1/auth/logout (Bearer token)
    A->>DB: Hapus token dari personal_access_tokens
    A-->>C: 200 OK { message: "Berhasil logout." }
```

### Poin Penting Autentikasi
- **Status Aktif**: Akun yang dinonaktifkan oleh Super Admin (`status_aktif = 0`) otomatis ditolak saat login (`403`) dan seluruh token serta penugasannya dicabut.
- **Proteksi Super Admin**: Akun dengan role `Super Admin` tidak dapat dinonaktifkan (`422`).
- **Auto-Logout di Frontend**: Interceptor Axios di `frontends/internal/src/lib/api.js` otomatis menghapus token di `localStorage` jika backend mengembalikan `401`.

---

## 3. Alur Kerja Switch Mode (3 Role Utama + 3 Sub Role)

SIMPEL memisahkan **Role Utama** (tersimpan di `users.role`) dan **Sub Role** (tersimpan di tabel `penugasan`, bukan di `users.role`).

- **3 Role Utama**:
  1. `Super Admin`: Kelola User (`add`, `edit`, `nonaktif` permanen non-Super Admin), Kelola Kejuruan + tunjuk Kajur, Daftarkan & Edit SKKNI.
  2. `Instruktur`: Penilaian KUK per Elemen (maks. 3 kesempatan `K`/`BK`) & Edit Laporan Mengajar.
  3. `Manajemen`: View-only seluruh Kejuruan, SKKNI, dan Pelatihan.
- **3 Sub Role (via Switch Mode)**:
  1. `ketua_kejuruan` (**Kajur**): Membuat Pelatihan, mengubah status Pelatihan (`Draft`/`Berjalan`/`Selesai`), dan menunjuk **PJ**.
  2. `pj` (**Penanggung Jawab**): Mengedit detail Pelatihan, mengeset **Kasi PS** & **Kepala UPT**, menambah Siswa, dan menunjuk **Tim**.
  3. `tim` (**Tim Pelatihan**): Menyusun Kurikulum (berdasarkan SKKNI & Unit Kompetensi + menunjuk Instruktur), mengatur Jadwal JP (+ menunjuk Instruktur), mengelola Bahan Pelatihan, dan menambah Siswa.

### Cara Kerja Header `X-Active-Assignment`
1. Saat user login (`POST /auth/login`) atau memanggil `GET /api/v1/internal/dashboard`, backend mengembalikan daftar `assignments` aktif milik user tersebut.
2. Saat user memilih mode kerja di dropdown **Switch Mode** pada navbar atas, frontend menyimpan `id` penugasan ke `localStorage` (`simpel_active_assignment`).
3. Interceptor Axios otomatis mengirim header `X-Active-Assignment: <id>` pada setiap request ke `/internal/*`.
4. Di backend, `InternalController::resolveMode()` memvalidasi apakah penugasan tersebut milik user dan berstatus `aktif`, lalu menentukan `capabilities` yang diizinkan pada request tersebut.

---

## 4. Alur Kerja End-to-End Fitur Utama

### A. Pendaftaran Publik → Siswa Pelatihan
1. Masyarakat membuka **Portal Publik (`:5174`)**, memilih pelatihan, dan mengirim form (`POST /api/v1/public/pendaftaran`) → tersimpan dengan status `menunggu`.
2. Pengelola internal membuka menu **Pendaftaran** (`GET /api/v1/internal/pendaftaran`) dan klik **Terima** (`PATCH /api/v1/internal/pendaftaran/{id}/status` dengan `{ "status": "diterima" }`).
3. Backend otomatis mengubah status menjadi `diterima` dan memasukkan data pendaftar ke tabel `siswa` pada pelatihan terkait.

### B. Siklus Pelatihan & Sertifikat
1. **Kajur** membuat pelatihan (`POST /internal/pelatihans`) dan menunjuk **PJ** (`POST /internal/pelatihans/{id}/assign`).
2. **PJ** melengkapi detail pelatihan + Kasi/KA UPT (`PATCH /internal/pelatihans/{id}/detail`) dan menunjuk **Tim**.
3. **Tim** menyusun Kurikulum dari SKKNI (`POST /internal/pelatihans/{id}/kurikulum`), Jadwal JP (`POST /internal/pelatihans/{id}/jadwal`), dan Bahan (`POST /internal/pelatihans/{id}/bahan`).
4. **Presensi**: Pencatatan kehadiran peserta per sesi jadwal (`POST /internal/pelatihans/{id}/presensi` dengan status `Hadir`/`Izin`/`Sakit`/`Alpha`).
5. **Instruktur**:
   - Menilai KUK per Elemen untuk setiap siswa dengan 3 kesempatan (`POST /internal/pelatihans/{id}/penilaian-kuk`).
   - Mengisi/mengedit uraian Laporan Mengajar (`PATCH /internal/kurikulum/{id}/laporan-mengajar`).
6. **Sertifikat & Verifikasi Publik**:
   - Internal menerbitkan sertifikat siswa (`POST /internal/pelatihans/{id}/sertifikat`) yang menghasilkan nomor unik `SIMPEL/YYYY/PPP/SSSS`.
   - Masyarakat dapat memverifikasi nomor sertifikat melalui Portal Publik (`GET /api/v1/public/sertifikat/verify/{nomor}`).

---

## 5. Alur Kerja Python Analytics Service

Service di `analytics-service/main.py` berjalan terpisah di port `8001`:
1. Membaca konfigurasi koneksi MySQL dari `analytics-service/.env`.
2. Mengambil data mentah dari tabel `pelatihan`, `siswa`, `presensi`, `pendaftaran`, dan `sertifikat` menggunakan `pymysql` + `pandas`.
3. Menyediakan 3 endpoint:
   - `GET /analytics/report` → ringkasan statistik periodik JSON untuk kebutuhan admin/dinas.
   - `GET /analytics/charts/pelatihan.png` → grafik batang distribusi status pelatihan menggunakan **Matplotlib**.
   - `GET /analytics/charts/presensi.json` → data grafik proporsi presensi menggunakan **Plotly**.

---

## 6. Keamanan Dasar & Error Handling API

- **CORS (`config/cors.php`)**: Mengizinkan akses dari origin frontend terpisah pada path `api/*` dan `up`.
- **JSON Exception Rendering (`bootstrap/app.php`)**: Semua request ke `api/*` otomatis menerima respons error dalam format JSON (`401`, `403`, `404`, `422`), bukan halaman HTML.
- **Validasi Input**: Setiap endpoint `POST`/`PUT`/`PATCH` menggunakan `$request->validate(...)` untuk memastikan tipe data, relasi foreign key (`exists:...`), dan enum valid.
- **Secret Management**: Kredensial database dan `APP_KEY` disimpan di `.env` (tidak di-hardcode di kode).

---

## 7. Ringkasan Pengujian Cepat

1. **Jalankan Backend**: Pastikan Laravel Herd melayani `http://sistempelatihanyanglain.test`.
2. **Jalankan Frontend Internal**: `cd frontends/internal` → `npm run dev` → buka `http://localhost:5173`.
3. **Jalankan Frontend Publik**: `cd frontends/public` → `npm run dev` → buka `http://localhost:5174`.
4. **Jalankan Python Analytics**: `cd analytics-service` → `uvicorn main:app --reload --port 8001`.
5. **Uji di Postman**: Lihat daftar lengkap endpoint dan payload di [docs/API_CONTRACT.md](API_CONTRACT.md).
