# Modul 04 — Internal Pelatihan, Workspace, Penilaian, Presensi & Sertifikat

Kembali ke [Pusat API Contract](../API_CONTRACT.md)

Base URL: `http://sistempelatihanyanglain.test/api/v1`

**Header Standar Modul Internal**:
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
X-Active-Assignment: <id_penugasan> # Opsional sesuai sub-role aktif (ketua_kejuruan / pj / tim)
```

---

## 4.1 Daftar, Buat, Status & Detail Pelatihan

- **Deskripsi**: Mengelola siklus hidup pelatihan dari pembuatan oleh Ketua Kejuruan, perubahan status (`Draft`/`Berjalan`/`Selesai`), pembaruan identitas oleh PJ, hingga membuka seluruh data workspace pelatihan.
- **Role**:
  - Lihat Daftar & Workspace: Semua Internal
  - Buat & Ubah Status: `ketua_kejuruan`
  - Edit Detail & Kasi/KA UPT: `pj`
- **Endpoint**:
  - Daftar & Buat: `/api/v1/internal/pelatihans` (`GET` / `POST`)
  - Workspace Lengkap: `/api/v1/internal/pelatihans/:id/workspace` (`GET`)
  - Ubah Status: `/api/v1/internal/pelatihans/:id/status` (`PATCH`)
  - Edit Detail PJ: `/api/v1/internal/pelatihans/:id/detail` (`PATCH`)
- **Method**: `GET` / `POST` / `PATCH`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`, `X-Active-Assignment`
- **URL Parameter**:
  - `:id` *(wajib pada workspace/status/detail, integer)* — ID pelatihan (`id_pelatihan`)
- **Query Parameter**: `-`
- **Request Body** (`POST /api/v1/internal/pelatihans`):
  ```json
  {
    "kode_pelatihan": "PLT-2026-02",
    "nama_pelatihan": "Backend API Laravel",
    "id_kejuruan": 1,
    "id_skkni": 1,
    "id_penanggung_jawab": 3,
    "tanggal_mulai": "2026-12-20",
    "tanggal_selesai": "2027-01-30",
    "status": "Draft"
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "id": 5,
    "message": "Pelatihan berhasil dibuat."
  }
  ```

---

## 4.2 Penugasan Sub-Role, Kurikulum, Jadwal, Bahan & Siswa

- **Deskripsi**: Menambahkan penugasan `pj`/`tim`, menyusun kurikulum dari Unit Kompetensi SKKNI, menjadwalkan JP harian, mencatat bahan pelatihan, serta mendaftarkan siswa ke pelatihan.
- **Role**:
  - Penugasan: `ketua_kejuruan` (menunjuk `pj`) / `pj` (menunjuk `tim`)
  - Kurikulum, Jadwal, Bahan: `tim`
  - Siswa: `pj` / `tim`
- **Endpoint**:
  - Penugasan: `/api/v1/internal/pelatihans/:id/assign` (`POST`)
  - Kurikulum: `/api/v1/internal/pelatihans/:id/kurikulum` (`POST`)
  - Jadwal JP: `/api/v1/internal/pelatihans/:id/jadwal` (`POST`)
  - Bahan Pelatihan: `/api/v1/internal/pelatihans/:id/bahan` (`POST`)
  - Siswa Pelatihan: `/api/v1/internal/pelatihans/:id/siswa` (`POST`)
- **Method**: `POST`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`, `X-Active-Assignment`
- **URL Parameter**:
  - `:id` *(wajib, integer)* — ID pelatihan (`id_pelatihan`)
- **Query Parameter**: `-`
- **Request Body** *(contoh `POST /api/v1/internal/pelatihans/:id/jadwal`)*:
  ```json
  {
    "tanggal": "2026-12-25",
    "jp_mulai": 1,
    "jp_selesai": 4,
    "topik": "Implementasi REST API & Auth",
    "ruangan": "Lab Komputer 1",
    "metode": "Hard Skill",
    "id_kurikulum": 1,
    "id_instruktur": 3
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "id": 14,
    "message": "Jadwal berhasil ditambahkan."
  }
  ```

---

## 4.3 Penilaian KUK & Laporan Mengajar Instruktur

- **Deskripsi**: Mengambil daftar Elemen & KUK beserta status 3 kesempatan penilaian siswa, menyimpan penilaian KUK (`K` / `BK`), serta memperbarui uraian laporan mengajar instruktur.
- **Role**: `Instruktur`
- **Endpoint**:
  - Ambil Data Penilaian KUK: `/api/v1/internal/pelatihans/:id/penilaian-kuk?id_uk=&id_siswa=` (`GET`)
  - Simpan Penilaian KUK: `/api/v1/internal/pelatihans/:id/penilaian-kuk` (`POST`)
  - Simpan Laporan Mengajar: `/api/v1/internal/kurikulum/:id/laporan-mengajar` (`PATCH`)
- **Method**: `GET` / `POST` / `PATCH`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`
- **URL Parameter**:
  - `:id` *(wajib, integer)* — ID pelatihan pada `/penilaian-kuk`, atau ID kurikulum pada `/laporan-mengajar`
- **Query Parameter** *(pada `GET /penilaian-kuk`)*:
  - `id_uk` *(wajib, integer)* — ID Unit Kompetensi
  - `id_siswa` *(wajib, integer)* — ID Siswa
- **Request Body** (`POST /api/v1/internal/pelatihans/:id/penilaian-kuk`):
  ```json
  {
    "id_kurikulum": 1,
    "id_siswa": 2,
    "id_kriteria": 10,
    "percobaan_1": "K",
    "percobaan_2": null,
    "percobaan_3": null
  }
  ```
- **Success Response** (`200 OK`):
  ```json
  {
    "message": "Penilaian KUK berhasil disimpan."
  }
  ```

---

## 4.4 Pendaftaran, Presensi, Sertifikat & Audit Log

- **Deskripsi**: Memverifikasi pendaftaran peserta dari portal publik (`diterima`/`ditolak`), mencatat presensi siswa per jadwal, menerbitkan/mencabut sertifikat, serta memantau audit log.
- **Role**: Internal (`Super Admin`, `Instruktur`, `Manajemen` untuk baca; role pengelola untuk ubah)
- **Endpoint**:
  - Daftar Pendaftaran: `/api/v1/internal/pendaftaran?status=` (`GET`)
  - Verifikasi Pendaftaran: `/api/v1/internal/pendaftaran/:id/status` (`PATCH`)
  - Presensi Pelatihan: `/api/v1/internal/pelatihans/:id/presensi` (`GET` / `POST`)
  - Sertifikat Pelatihan: `/api/v1/internal/pelatihans/:id/sertifikat` (`GET` / `POST`)
  - Cabut Sertifikat: `/api/v1/internal/sertifikat/:id/revoke` (`PATCH`)
  - Daftar Siswa / Penugasan / Audit Log: `/api/v1/internal/siswa`, `/api/v1/internal/penugasan`, `/api/v1/internal/audit-logs` (`GET`)
- **Method**: `GET` / `POST` / `PATCH`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`
- **URL Parameter**:
  - `:id` *(wajib pada endpoint berparameter, integer)* — ID pendaftaran, ID pelatihan, atau ID sertifikat sesuai endpoint
- **Query Parameter** *(pada `GET /pendaftaran`)*:
  - `status` *(opsional, string)* — Filter status (`menunggu`, `diterima`, `ditolak`)
- **Request Body** (`PATCH /api/v1/internal/pendaftaran/:id/status`):
  ```json
  {
    "status": "diterima"
  }
  ```
- **Success Response** (`200 OK`):
  ```json
  {
    "message": "Status pendaftaran diperbarui."
  }
  ```
