# API Contract — SIMPEL (`/api/v1`)

Base URL: `http://sistempelatihanyanglain.test/api/v1`

## 1. Autentikasi & Switch Mode
| Method | Endpoint | Auth | Deskripsi |
|---|---|---|---|
| `POST` | `/auth/login` | Public | Login (`username`, `password`) → mengembalikan `token` Bearer + `user` + `assignments` |
| `GET` | `/auth/me` | Bearer | Data user aktif & daftar penugasan |
| `POST` | `/auth/logout` | Bearer | Mencabut token Bearer aktif |

**Header Wajib Internal**:
- `Authorization: Bearer <token>`
- `X-Active-Assignment: <id_penugasan>` *(opsional, untuk Switch Mode ke `ketua_kejuruan`, `pj`, atau `tim`)*

## 2. Endpoint Publik (Portal Khalayak Umum)
| Method | Endpoint | Deskripsi |
|---|---|---|
| `GET` | `/public/summary` | Ringkasan statistik kejuruan, SKKNI, pelatihan, dan siswa |
| `GET` | `/public/kejuruans` | Daftar kejuruan |
| `GET` | `/public/pelatihans` | Katalog pelatihan (`?q=`, `?status=`, `?kejuruan_id=`) |
| `GET` | `/public/pelatihans/{id}` | Detail pelatihan, kurikulum, jadwal, jumlah siswa |
| `POST` | `/public/pendaftaran` | Pendaftaran peserta baru dari publik |
| `GET` | `/public/sertifikat/verify/{nomor}` | Verifikasi keaslian sertifikat |

## 3. Endpoint Internal (Role-based)
| Method | Endpoint | Role / Sub-Role | Deskripsi |
|---|---|---|---|
| `GET` | `/internal/dashboard` | Semua Internal | Data dashboard sesuai role/mode aktif |
| `GET/POST/PUT` | `/internal/users` | Super Admin | Kelola akun user |
| `PATCH` | `/internal/users/{id}/deactivate` | Super Admin | Nonaktifkan user non-Super Admin |
| `GET/POST` | `/internal/kejuruans` | Super Admin | Kelola kejuruan & tunjuk Kajur |
| `GET/POST/PUT` | `/internal/skknis` | Super Admin | Kelola SKKNI & Unit Kompetensi |
| `GET/POST` | `/internal/pelatihans` | Kajur | Daftar & buat pelatihan |
| `PATCH` | `/internal/pelatihans/{id}/status` | Kajur | Ubah status (`Draft`/`Berjalan`/`Selesai`) |
| `PATCH` | `/internal/pelatihans/{id}/detail` | PJ | Edit detail & set Kasi/KA UPT |
| `POST` | `/internal/pelatihans/{id}/assign` | Kajur / PJ | Tunjuk `pj` atau `tim` |
| `POST` | `/internal/pelatihans/{id}/kurikulum` | Tim | Tambah kurikulum dari SKKNI + instruktur |
| `POST` | `/internal/pelatihans/{id}/jadwal` | Tim | Tambah jadwal JP |
| `POST` | `/internal/pelatihans/{id}/bahan` | Tim | Tambah bahan pelatihan |
| `POST` | `/internal/pelatihans/{id}/siswa` | PJ / Tim | Tambah siswa |
| `GET/POST` | `/internal/pelatihans/{id}/penilaian-kuk` | Instruktur | Penilaian KUK per elemen (3 kesempatan) |
| `PATCH` | `/internal/kurikulum/{id}/laporan-mengajar` | Instruktur | Edit laporan mengajar |
| `GET/PATCH` | `/internal/pendaftaran` | Internal | Verifikasi pendaftaran (`diterima`/`ditolak`) |
| `GET/POST` | `/internal/pelatihans/{id}/presensi` | Internal | Pencatatan presensi per jadwal |
| `GET/POST` | `/internal/pelatihans/{id}/sertifikat` | Internal | Penerbitan & pencabutan sertifikat |

## 4. Python Analytics Service (`http://127.0.0.1:8001`)
| Method | Endpoint | Deskripsi |
|---|---|---|
| `GET` | `/analytics/report` | Laporan statistik periodik JSON untuk admin/dinas |
| `GET` | `/analytics/charts/pelatihan.png` | Grafik distribusi pelatihan (Matplotlib PNG) |
| `GET` | `/analytics/charts/presensi.json` | Grafik proporsi presensi (Plotly JSON) |
