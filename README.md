# SIMPEL API (Backend)

Backend Laravel untuk **SIMPEL** yang difokuskan sebagai **API/JSON** untuk 2 frontend terpisah:

- `frontends/internal` (manajemen internal, role-based)
- `frontends/public` (portal publik)

Web route Laravel bawaan masih tersedia (untuk kompatibilitas/internal), tetapi integrasi frontend baru menggunakan `/api/v1/*`.

## Stack

- PHP 8.5+ / Laravel 12
- MySQL (utama), SQLite (default test)
- Token auth API custom (Bearer token, tabel `personal_access_tokens`)

## Setup cepat

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
```

Jalankan via Herd/Laragon (project ini memakai Herd): `http://sistempelatihanyanglain.test`

## Konfigurasi API penting (`.env`)

- `API_TOKEN_TTL_DAYS=7` masa berlaku token Bearer API
- `CORS_ALLOWED_ORIGINS=...` daftar origin frontend (comma-separated)

## Auth API (Bearer)

- Login internal/publik: `POST /api/v1/auth/login`
- Register publik (role Peserta): `POST /api/v1/public/auth/register`
- Profil token aktif: `GET /api/v1/auth/me` (juga tersedia di prefix public)
- Logout/revoke token aktif: `POST /api/v1/auth/logout`

Header:

```http
Authorization: Bearer <token>
Accept: application/json
```

## Mode penugasan (internal API)

Mode penugasan aktif (PJ/TIM/Ketua Kejuruan) dikirim per-request:

```http
X-Active-Assignment: <assignment_id>
```

Endpoint bantuan:

- `GET /api/v1/internal/mode` (mode aktif + assignment tersedia)
- `POST /api/v1/internal/mode/active` body `{ "assignment_id": number }`
- `POST /api/v1/internal/mode/normal`
- `GET /api/v1/internal/abilities?pelatihan_id=...`

## Endpoint utama

### Public (`/api/v1/public`)
- `GET /summary`
- `GET /kejuruans`
- `GET /skknis`, `GET /skknis/{id}`
- `GET /instrukturs`
- `GET /pelatihans`, `GET /pelatihans/{id}`
- `GET /pendaftaran/status?email=&nik=`
- `GET /sertifikat/verify/{nomor}`
- Auth: `POST /auth/register`, `POST /auth/login`, `GET /auth/me`, `POST /auth/logout`
- Peserta login: `POST /pendaftaran`, `GET /pendaftaran/mine`

### Internal (`/api/v1/internal`, butuh Bearer token)
- Dashboard/master: `/dashboard`, `/users*`, `/kejuruans*`, `/skknis*`, `/units*`
- Pelatihan: `/pelatihans*` (detail/workspace/siswa/kurikulum/jadwal/bahan/penilaian-kuk/status/assign)
- Operasional: `/pendaftaran*`, `/pelatihans/{id}/presensi`, `/pelatihans/{id}/sertifikat`, `/sertifikat/{id}/revoke`
- Audit/monitoring: `/penugasan`, `/audit-logs`

## Proteksi & aturan akses

- Token API wajib untuk endpoint protected (`api.auth`).
- Internal API memakai validasi mode aktif (`X-Active-Assignment`) + guard read-only.
- Endpoint mutasi internal diproteksi `api.ability:*` yang memetakan ke `config/access.php` + `App\Support\AccessResolver` (konsisten dengan Gate web).
- Rate limit diterapkan pada login/register dan endpoint API (throttle).

## Envelope respons API

Semua respons `/api/v1/*` memakai satu envelope ringan: `success`, `message`, dan `data` (bila ada). Key lama yang sudah dipakai frontend (misalnya `token`, `user`, `assignments`, `required_ability`) tetap dikirimkan agar tidak merusak integrasi yang ada.

Contoh sukses:

```json
{
  "success": true,
  "message": "Login berhasil.",
  "token": "...",
  "token_type": "Bearer",
  "expires_at": "...",
  "user": {},
  "assignments": []
}
```

Contoh gagal:

```json
{
  "success": false,
  "message": "Akses ditolak. Anda tidak memiliki izin untuk aksi ini.",
  "required_ability": "manage-users"
}
```

## Format error API (ringkas)

- `401` unauthenticated/token invalid/expired
- `403` akses ditolak / mode penugasan tidak valid
- `404` data/route tidak ditemukan
- `422` validasi gagal (`message`, `errors`)
- `429` terlalu banyak request

## Testing

```bash
php artisan test --compact
```

Untuk parity MySQL seperti environment utama:

```bash
# PowerShell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='sistempelatihanyanglain_test'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''; php artisan test --compact
```

## Catatan

- Frontend internal/public adalah project terpisah di folder `frontends/` dan memakai `VITE_API_BASE`.
- DB dump SIMPEL disalin ke DB lokal project (`sistempelatihanyanglain_simpel`) saat setup migrasi.
