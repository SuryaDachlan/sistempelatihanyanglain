# Modul 01 — Autentikasi & Switch Mode

Kembali ke [Pusat API Contract](../API_CONTRACT.md)

Base URL: `http://sistempelatihanyanglain.test/api/v1`

---

## 1.1 Login Internal & Publik

- **Deskripsi**: Mengautentikasi pengguna (Internal atau Peserta Publik) dan menerbitkan Bearer Token untuk mengakses endpoint terproteksi.
- **Role**: Public (Semua pengguna terdaftar dengan status aktif)
- **Endpoint**: `/api/v1/auth/login` *(atau `/api/v1/public/auth/login`)*
- **Method**: `POST`
- **Headers**:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
- **URL Parameter**: `-` *(Tidak ada)*
- **Query Parameter**: `-` *(Tidak ada)*
- **Request Body**:
  ```json
  {
    "username": "Surya",
    "password": "password",
    "device_name": "internal-web"
  }
  ```
- **Success Response** (`200 OK`):
  ```json
  {
    "message": "Login berhasil.",
    "token": "64-char-random-bearer-token",
    "token_type": "Bearer",
    "expires_at": "2026-12-23T10:00:00+00:00",
    "user": {
      "id_user": 1,
      "nama_lengkap": "Surya Dachlan",
      "username": "Surya",
      "role": "Super Admin",
      "kejuruan_id": null,
      "status_aktif": true
    },
    "assignments": []
  }
  ```

---

## 1.2 Registrasi Akun Publik (Peserta)

- **Deskripsi**: Mendaftarkan akun peserta baru pada portal publik dan langsung mengembalikan Bearer Token.
- **Role**: Public (Khalayak Umum)
- **Endpoint**: `/api/v1/public/auth/register`
- **Method**: `POST`
- **Headers**:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
- **URL Parameter**: `-` *(Tidak ada)*
- **Query Parameter**: `-` *(Tidak ada)*
- **Request Body**:
  ```json
  {
    "nama_lengkap": "Budi Santoso",
    "username": "budi.santoso",
    "email": "budi@example.com",
    "telepon": "081234567890",
    "password": "password123"
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "message": "Akun peserta berhasil dibuat.",
    "token": "64-char-random-bearer-token",
    "token_type": "Bearer",
    "expires_at": "2026-12-23T10:00:00+00:00",
    "user": {
      "id_user": 12,
      "nama_lengkap": "Budi Santoso",
      "username": "budi.santoso",
      "role": "Peserta",
      "status_aktif": true
    }
  }
  ```

---

## 1.3 Profil Aktif & Mode Switch (`me`)

- **Deskripsi**: Mengambil profil user yang sedang login, daftar penugasan sub-role yang tersedia, serta `capabilities` aktif (berdasarkan header `X-Active-Assignment` jika diswitch).
- **Role**: Semua Role Terautentikasi (`Super Admin`, `Instruktur`, `Manajemen`, `Peserta`)
- **Endpoint**: `/api/v1/auth/me` *(atau `/api/v1/public/auth/me`)*
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  Authorization: Bearer <token>
  X-Active-Assignment: <id_penugasan> # Opsional, untuk Switch Mode (ketua_kejuruan / pj / tim)
  ```
- **URL Parameter**: `-` *(Tidak ada)*
- **Query Parameter**: `-` *(Tidak ada)*
- **Request Body**: `-` *(Tidak ada)*
- **Success Response** (`200 OK`):
  ```json
  {
    "user": {
      "id_user": 2,
      "nama_lengkap": "Dewi",
      "username": "Dewi",
      "role": "Instruktur"
    },
    "mode": {
      "mode_type": "sub_role",
      "active_role": "ketua_kejuruan",
      "active_assignment": {
        "id": 1,
        "sub_role": "ketua_kejuruan",
        "kejuruan_id": 1,
        "pelatihan_id": null
      },
      "available_assignments": [
        {
          "id": 1,
          "sub_role": "ketua_kejuruan",
          "nama_kejuruan": "Teknologi Informasi"
        }
      ],
      "capabilities": ["create-pelatihan", "update-status-pelatihan", "assign-pj"]
    }
  }
  ```

---

## 1.4 Logout (Cabut Token)

- **Deskripsi**: Menghapus/mencabut Bearer Token yang sedang digunakan dari `personal_access_tokens`.
- **Role**: Semua Role Terautentikasi
- **Endpoint**: `/api/v1/auth/logout` *(atau `/api/v1/public/auth/logout`)*
- **Method**: `POST`
- **Headers**:
  ```http
  Accept: application/json
  Authorization: Bearer <token>
  ```
- **URL Parameter**: `-` *(Tidak ada)*
- **Query Parameter**: `-` *(Tidak ada)*
- **Request Body**: `{}`
- **Success Response** (`200 OK`):
  ```json
  {
    "message": "Logout berhasil. Token telah dicabut."
  }
  ```
