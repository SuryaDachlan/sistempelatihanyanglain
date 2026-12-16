# Pusat API Contract — SIMPEL

Dokumen ini adalah **pusat indeks API Contract** untuk ekosistem **SIMPEL** yang dipecah secara modular di folder [`docs/api-contract/`](./api-contract/).

## Informasi Umum
- **Backend Utama (Laravel 13 REST API)**: `http://sistempelatihanyanglain.test/api/v1` (definisi route di [`routes/api.php`](../routes/api.php))
- **Analytics Service (Python FastAPI)**: `http://127.0.0.1:8001` (definisi endpoint di [`analytics-service/main.py`](../analytics-service/main.py), dilengkapi dokumentasi interaktif OpenAPI bawaan FastAPI di `http://127.0.0.1:8001/docs`)
- **Format Kontrak**: Markdown modular manual (bukan hasil generator eksternal seperti Swagger/Stoplight).

## Konvensi Penulisan
Setiap endpoint di dalam modul kontrak mengikuti standar 9 komponen:
1. **Deskripsi**: Nama fungsi & kegunaan endpoint
2. **Role**: Role utama (`Super Admin`, `Instruktur`, `Manajemen`, `Peserta`) atau sub-role (`ketua_kejuruan`, `pj`, `tim`) yang berhak mengakses
3. **Endpoint**: URL lengkap; parameter path ditandai dengan `:` (contoh: `:id`, `:nomor`), dan query parameter ditandai dengan `?`
4. **Method**: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`
5. **Headers**: Header wajib/opsional (`Accept: application/json`, `Content-Type`, `Authorization: Bearer <token>`, `X-Active-Assignment: <id_penugasan>`)
6. **URL Parameter**: Penjelasan parameter `:param`
7. **Query Parameter**: Penjelasan parameter filter `?param=`
8. **Request Body**: Contoh JSON atau `multipart/form-data`
9. **Success Response**: Contoh JSON respons sukses (`200 OK` / `201 Created`)

## Daftar Modul API Contract

| Modul | Cakupan Endpoint | File |
|---|---|---|
| **01. Autentikasi & Switch Mode** | Login, Register Publik, Profil & Mode Aktif (`/auth/me`), Logout | [01-auth.md](./api-contract/01-auth.md) |
| **02. Portal Publik** | Summary, Kejuruan, Instruktur, Katalog & Detail Pelatihan, SKKNI & Kurikulum, Pendaftaran & Selfie, Verifikasi Sertifikat | [02-public-portal.md](./api-contract/02-public-portal.md) |
| **03. Internal Master Data** | Dashboard, Users, Kejuruan & Kajur, SKKNI, Unit Kompetensi, Upload Template CSV/Excel, EK & KUK | [03-internal-master.md](./api-contract/03-internal-master.md) |
| **04. Internal Pelatihan & Workspace** | Pelatihan, Status, Detail PJ, Penugasan, Kurikulum, Jadwal, Bahan, Siswa, Penilaian KUK, Laporan Mengajar, Pendaftaran, Presensi, Sertifikat, Audit Log | [04-internal-pelatihan.md](./api-contract/04-internal-pelatihan.md) |
| **05. Python Analytics Service** | Laporan Statistik JSON, Grafik Pelatihan PNG, Grafik Presensi Plotly JSON | [05-analytics-python.md](./api-contract/05-analytics-python.md) |

## Contoh Error Response Standar
- **401 Unauthorized** *(Token tidak ada / kedaluwarsa)*:
  ```json
  { "message": "Unauthenticated." }
  ```
- **403 Forbidden** *(Role / sub-role tidak berwenang)*:
  ```json
  { "message": "Hanya Super Admin yang dapat menambah user." }
  ```
- **422 Unprocessable Entity** *(Validasi input gagal)*:
  ```json
  {
    "message": "The given data was invalid.",
    "errors": {
      "kode_unit": ["Kode unit wajib diisi atau dicantumkan pada template."]
    }
  }
  ```
