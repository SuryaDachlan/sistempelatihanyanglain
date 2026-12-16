# Modul 03 — Internal Master Data (Dashboard, Users, Kejuruan, SKKNI, Unit, EK & KUK)

Kembali ke [Pusat API Contract](../API_CONTRACT.md)

Base URL: `http://sistempelatihanyanglain.test/api/v1`

**Header Standar Modul Internal**:
```http
Accept: application/json
Authorization: Bearer <token>
X-Active-Assignment: <id_penugasan> # Opsional untuk Switch Mode
```

---

## 3.1 Dashboard Internal

- **Deskripsi**: Mengambil statistik ringkasan, pelatihan terbaru, dan distribusi role sesuai role/mode aktif.
- **Role**: Semua Role Internal (`Super Admin`, `Instruktur`, `Manajemen`, `ketua_kejuruan`, `pj`, `tim`)
- **Endpoint**: `/api/v1/internal/dashboard`
- **Method**: `GET`
- **Headers**: `Accept`, `Authorization`, `X-Active-Assignment` (opsional)
- **URL Parameter**: `-`
- **Query Parameter**: `-`
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  ```json
  {
    "mode": {
      "mode_type": "main",
      "active_role": "Super Admin",
      "capabilities": ["manage-users", "manage-kejuruan", "assign-kajur", "manage-skkni"]
    },
    "stats": {
      "users": 8,
      "kejuruans": 2,
      "skknis": 3,
      "pelatihans": 4,
      "siswa": 15
    }
  }
  ```

---

## 3.2 Manajemen Akun Pengguna (`users`)

- **Deskripsi**: Melihat daftar akun, menambah akun baru, mengubah data akun, menonaktifkan atau mengaktifkan kembali akun pengguna.
- **Role**: `Super Admin`
- **Endpoint**:
  - Daftar: `/api/v1/internal/users?status=&role=&q=` (`GET`)
  - Tambah: `/api/v1/internal/users` (`POST`)
  - Ubah: `/api/v1/internal/users/:id` (`PUT`)
  - Nonaktifkan: `/api/v1/internal/users/:id/deactivate` (`PATCH`)
  - Aktifkan: `/api/v1/internal/users/:id/activate` (`PATCH`)
- **Method**: `GET` / `POST` / `PUT` / `PATCH`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`
- **URL Parameter**:
  - `:id` *(wajib pada `PUT`/`PATCH`, integer)* — ID pengguna (`id_user`)
- **Query Parameter** *(pada `GET`)*:
  - `status` *(opsional, string)* — `aktif` atau `nonaktif`
  - `role` *(opsional, string)* — `Super Admin`, `Instruktur`, `Manajemen`
  - `q` *(opsional, string)* — Cari nama lengkap atau username
- **Request Body** (`POST /api/v1/internal/users`):
  ```json
  {
    "nama_lengkap": "Andi Wijaya",
    "username": "Andi Wijaya",
    "email": "andi@example.com",
    "password": "password123",
    "role": "Instruktur",
    "kejuruan_id": 1,
    "status_aktif": true
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "message": "User berhasil ditambahkan.",
    "data": {
      "id_user": 15,
      "nama_lengkap": "Andi Wijaya",
      "username": "Andi Wijaya",
      "role": "Instruktur",
      "status_aktif": true
    }
  }
  ```

---

## 3.3 Manajemen Kejuruan & Penunjukan Ketua Kejuruan

- **Deskripsi**: Melihat daftar kejuruan atau menambahkan kejuruan baru sekaligus menunjuk Ketua Kejuruan (`ketua_kejuruan`).
- **Role**: Lihat: Semua Internal | Tambah: `Super Admin`
- **Endpoint**: `/api/v1/internal/kejuruans`
- **Method**: `GET` / `POST`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`
- **URL Parameter**: `-`
- **Query Parameter**: `-`
- **Request Body** (`POST`):
  ```json
  {
    "kode_kejuruan": "OTM-01",
    "nama_kejuruan": "Teknik Otomotif",
    "id_ketua_kejuruan": 2,
    "deskripsi": "Bidang keahlian perawatan dan perbaikan kendaraan."
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "id": 3,
    "message": "Kejuruan & Kajur berhasil ditambahkan."
  }
  ```

---

## 3.4 Manajemen SKKNI

- **Deskripsi**: Melihat daftar SKKNI, melihat detail satu SKKNI beserta unit kompetensinya, mendaftarkan SKKNI baru, atau memperbarui SKKNI.
- **Role**: Lihat: Semua Internal | Tambah & Edit: `Super Admin`
- **Endpoint**:
  - Daftar: `/api/v1/internal/skknis` (`GET`)
  - Detail: `/api/v1/internal/skknis/:id` (`GET`)
  - Tambah: `/api/v1/internal/skknis` (`POST`)
  - Edit: `/api/v1/internal/skknis/:id` (`PUT`)
- **Method**: `GET` / `POST` / `PUT`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`
- **URL Parameter**:
  - `:id` *(wajib pada detail & `PUT`, integer)* — ID SKKNI (`id_skkni`)
- **Query Parameter**: `-`
- **Request Body** (`POST /api/v1/internal/skknis`):
  ```json
  {
    "nomor_skkni": "KEP.282/MEN/XI/2016",
    "tahun": 2016,
    "tentang": "Penetapan SKKNI Bidang Software Development",
    "id_kejuruan": 1,
    "deskripsi": "Standar kompetensi pemrograman aplikasi."
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "id": 4,
    "message": "SKKNI berhasil didaftarkan."
  }
  ```

---

## 3.5 Unit Kompetensi & Upload Template CSV/Excel

- **Deskripsi**: Mengunduh contoh template Excel resmi, menambahkan Unit Kompetensi (manual atau via file `.xlsx`/`.csv`/`.txt` yang otomatis membuat EK & KUK), serta mengedit atau menghapus Unit Kompetensi.
- **Role**: Unduh Template: Semua Internal | Tambah, Edit, Hapus: `Super Admin`
- **Endpoint**:
  - Unduh Template: `/api/v1/internal/skknis/template-unit` (`GET`)
  - Tambah Unit (Manual / Upload): `/api/v1/internal/skknis/:id/units` (`POST`)
  - Edit Unit: `/api/v1/internal/units/:id` (`PUT`)
  - Hapus Unit: `/api/v1/internal/units/:id` (`DELETE`)
- **Method**: `GET` / `POST` / `PUT` / `DELETE`
- **Headers**:
  ```http
  Accept: application/json
  Authorization: Bearer <token>
  Content-Type: multipart/form-data # Jika upload file template pada POST /units
  ```
- **URL Parameter**:
  - `:id` *(wajib, integer)* — ID SKKNI pada `POST /skknis/:id/units`, atau ID Unit (`id_uk`) pada `PUT`/`DELETE /units/:id`
- **Query Parameter**: `-`
- **Request Body** (`POST /api/v1/internal/skknis/:id/units` — `multipart/form-data`):
  ```json
  {
    "kode_unit": "J.620100.001.01",
    "judul_unit": "Menggunakan Struktur Data",
    "template": "<file .xlsx / .csv / .txt opsional, max 5MB>"
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "message": "Unit kompetensi beserta tabel elemen & kriteria berhasil dibuat dari template.",
    "from_template": true,
    "data": {
      "id_uk": 12,
      "id_skkni": 1,
      "kode_unit": "J.620100.001.01",
      "nama_uk": "Menggunakan Struktur Data",
      "elemen_kompetensis": []
    }
  }
  ```

---

## 3.6 Elemen Kompetensi (EK) & Kriteria Unjuk Kerja (KUK)

- **Deskripsi**: Mengambil detail satu Unit Kompetensi beserta tabel EK & KUK di dalamnya, atau menyimpan pembaruan seluruh daftar EK & KUK pada unit tersebut.
- **Role**: Lihat: Semua Internal | Edit EK & KUK: `Super Admin`
- **Endpoint**:
  - Detail Unit, EK & KUK: `/api/v1/internal/units/:id` (`GET`)
  - Simpan Perubahan EK & KUK: `/api/v1/internal/units/:id/elemen` (`PUT`)
- **Method**: `GET` / `PUT`
- **Headers**: `Accept`, `Content-Type: application/json`, `Authorization`
- **URL Parameter**:
  - `:id` *(wajib, integer)* — ID Unit Kompetensi (`id_uk`)
- **Query Parameter**: `-`
- **Request Body** (`PUT /api/v1/internal/units/:id/elemen`):
  ```json
  {
    "elemen": [
      {
        "urutan": 1,
        "nama_elemen": "Mengidentifikasi struktur data yang dibutuhkan",
        "kriteria": [
          {
            "urutan": 1,
            "deskripsi": "Kebutuhan struktur data diidentifikasi sesuai spesifikasi program."
          },
          {
            "urutan": 2,
            "deskripsi": "Struktur data dipilih sesuai kebutuhan pengolahan data."
          }
        ]
      }
    ]
  }
  ```
- **Success Response** (`200 OK`):
  ```json
  {
    "message": "Tabel elemen kompetensi & kriteria unjuk kerja berhasil diperbarui.",
    "data": {
      "id_uk": 12,
      "kode_unit": "J.620100.001.01",
      "nama_uk": "Menggunakan Struktur Data",
      "elemen_kompetensis": [
        {
          "id_elemen": 25,
          "urutan": 1,
          "nama_elemen": "Mengidentifikasi struktur data yang dibutuhkan",
          "kriteria_kerjas": [
            {
              "id_kriteria": 60,
              "urutan": 1,
              "deskripsi": "Kebutuhan struktur data diidentifikasi sesuai spesifikasi program."
            }
          ]
        }
      ]
    }
  }
  ```
