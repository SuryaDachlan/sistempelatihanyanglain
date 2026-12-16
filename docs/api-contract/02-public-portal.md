# Modul 02 — Portal Publik (Khalayak Umum)

Kembali ke [Pusat API Contract](../API_CONTRACT.md)

Base URL: `http://sistempelatihanyanglain.test/api/v1`

---

## 2.1 Ringkasan Statistik Portal Publik

- **Deskripsi**: Mengambil ringkasan jumlah kejuruan, SKKNI, pelatihan, peserta, kurikulum, dan instruktur aktif untuk beranda publik.
- **Role**: Public (Tanpa Login)
- **Endpoint**: `/api/v1/public/summary`
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  ```
- **URL Parameter**: `-`
- **Query Parameter**: `-`
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  ```json
  {
    "total_kejuruan": 2,
    "total_skkni": 3,
    "total_pelatihan": 4,
    "pelatihan_berjalan": 2,
    "pelatihan_selesai": 1,
    "total_siswa": 15,
    "total_kurikulum": 6,
    "total_instruktur": 5
  }
  ```

---

## 2.2 Daftar Kejuruan & Instruktur Publik

- **Deskripsi**: Mengambil daftar bidang kejuruan beserta jumlah pelatihan & SKKNI, atau daftar instruktur aktif.
- **Role**: Public (Tanpa Login)
- **Endpoint**: `/api/v1/public/kejuruans` *(dan `/api/v1/public/instrukturs`)*
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  ```
- **URL Parameter**: `-`
- **Query Parameter**: `-`
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  ```json
  {
    "data": [
      {
        "id_kejuruan": 1,
        "kode_kejuruan": "TIK-01",
        "nama_kejuruan": "Teknologi Informasi dan Komunikasi",
        "deskripsi": "Bidang pelatihan pemrograman dan jaringan.",
        "ketua_kejuruan": "Dewi",
        "pelatihan_count": 3,
        "skkni_count": 2
      }
    ]
  }
  ```

---

## 2.3 Katalog Program Pelatihan Publik

- **Deskripsi**: Mengambil daftar program pelatihan untuk publik dengan dukungan pencarian kata kunci, filter status, dan filter kejuruan.
- **Role**: Public (Tanpa Login)
- **Endpoint**: `/api/v1/public/pelatihans?q=&status=&kejuruan_id=`
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  ```
- **URL Parameter**: `-`
- **Query Parameter**:
  - `q` *(opsional, string)* — Kata kunci nama pelatihan, kode pelatihan, atau nama kejuruan
  - `status` *(opsional, string)* — Filter status (`Draft`, `Berjalan`, `Selesai`)
  - `kejuruan_id` *(opsional, integer)* — Filter berdasarkan ID kejuruan
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  ```json
  {
    "data": [
      {
        "id_pelatihan": 1,
        "kode_pelatihan": "PLT-2026-01",
        "nama_pelatihan": "Junior Web Developer",
        "status": "Berjalan",
        "nama_kejuruan": "Teknologi Informasi dan Komunikasi",
        "nomor_skkni": "KEP.282/MEN/XI/2016",
        "siswa_count": 10,
        "kurikulum_count": 4,
        "jadwal_count": 6
      }
    ]
  }
  ```

---

## 2.4 Detail Program Pelatihan Publik

- **Deskripsi**: Mengambil detail satu pelatihan beserta daftar kurikulum dan jadwal pembelajaran.
- **Role**: Public (Tanpa Login)
- **Endpoint**: `/api/v1/public/pelatihans/:id`
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  ```
- **URL Parameter**:
  - `:id` *(wajib, integer)* — ID pelatihan (`id_pelatihan`)
- **Query Parameter**: `-`
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  ```json
  {
    "data": {
      "pelatihan": {
        "id_pelatihan": 1,
        "kode_pelatihan": "PLT-2026-01",
        "nama_pelatihan": "Junior Web Developer",
        "nama_kejuruan": "Teknologi Informasi dan Komunikasi",
        "nomor_skkni": "KEP.282/MEN/XI/2016",
        "judul_skkni": "Bidang Software Development"
      },
      "kurikulum": [
        {
          "id_kurikulum": 1,
          "kode_unit": "J.620100.001.01",
          "judul_unit": "Menggunakan Struktur Data",
          "teori_jam": 2,
          "praktek_jam": 6,
          "total_jam": 8
        }
      ],
      "jadwal": [],
      "jumlah_siswa": 10
    }
  }
  ```

---

## 2.5 Daftar & Detail SKKNI Kurikulum Publik

- **Deskripsi**: Menampilkan daftar SKKNI yang dianut sebagai acuan kurikulum beserta detail Unit Kompetensi, Elemen Kompetensi (EK), dan Kriteria Unjuk Kerja (KUK).
- **Role**: Public (Tanpa Login)
- **Endpoint**:
  - Daftar: `/api/v1/public/skknis?q=&kejuruan_id=`
  - Detail: `/api/v1/public/skknis/:id`
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  ```
- **URL Parameter**:
  - `:id` *(wajib pada endpoint detail, integer)* — ID SKKNI (`id_skkni`)
- **Query Parameter** *(pada endpoint daftar)*:
  - `q` *(opsional, string)* — Pencarian nomor SKKNI, judul, atau kejuruan
  - `kejuruan_id` *(opsional, integer)* — Filter berdasarkan ID kejuruan
- **Request Body**: `-`
- **Success Response** (`200 OK` pada `/api/v1/public/skknis/:id`):
  ```json
  {
    "data": {
      "id_skkni": 1,
      "nomor_skkni": "KEP.282/MEN/XI/2016",
      "tahun": 2016,
      "tentang": "Penetapan SKKNI Bidang Software Development",
      "nama_kejuruan": "Teknologi Informasi dan Komunikasi",
      "pelatihans": [
        {
          "id_pelatihan": 1,
          "kode_pelatihan": "PLT-2026-01",
          "nama_pelatihan": "Junior Web Developer",
          "status": "Berjalan"
        }
      ],
      "units": [
        {
          "id_uk": 1,
          "kode_unit": "J.620100.001.01",
          "nama_uk": "Menggunakan Struktur Data",
          "elemen_count": 2,
          "kriteria_count": 3,
          "elemen_kompetensis": [
            {
              "id_elemen": 1,
              "urutan": 1,
              "nama_elemen": "Mengidentifikasi struktur data yang dibutuhkan",
              "kriteria_kerjas": [
                {
                  "id_kriteria": 1,
                  "urutan": 1,
                  "deskripsi": "Kebutuhan struktur data diidentifikasi sesuai spesifikasi program."
                }
              ]
            }
          ]
        }
      ]
    }
  }
  ```

---

## 2.6 Pendaftaran Peserta Online & Riwayat Pendaftaran

- **Deskripsi**: Mengirim formulir pendaftaran kejuruan beserta biodata lengkap dan upload foto selfie, serta melihat daftar pendaftaran milik akun yang login.
- **Role**: `Peserta` (Publik Terautentikasi Bearer Token)
- **Endpoint**:
  - Kirim Pendaftaran: `/api/v1/public/pendaftaran` (`POST`)
  - Riwayat Pendaftaran Saya: `/api/v1/public/pendaftaran/mine` (`GET`)
  - Cek Status Publik: `/api/v1/public/pendaftaran/status?q=` (`GET`, tanpa login)
- **Method**: `POST` / `GET`
- **Headers**:
  ```http
  Accept: application/json
  Authorization: Bearer <token>
  Content-Type: multipart/form-data # Khusus POST /public/pendaftaran (upload foto_selfie)
  ```
- **URL Parameter**: `-`
- **Query Parameter**:
  - `q` *(opsional pada `/pendaftaran/status`, string)* — Nama atau nomor telepon pendaftar
- **Request Body** (`multipart/form-data` untuk `POST /public/pendaftaran`):
  ```json
  {
    "id_kejuruan": 1,
    "nama": "Budi Santoso",
    "nik": "3578012345670001",
    "tempat_lahir": "Surabaya",
    "tanggal_lahir": "2000-05-12",
    "jenis_kelamin": "Laki-laki",
    "alamat": "Jl. Dukuh Menanggal No. 10, Surabaya",
    "email": "budi@example.com",
    "telepon": "081234567890",
    "pendidikan_terakhir": "SMA/SMK",
    "instansi_asal": "SMK Negeri 1 Surabaya",
    "foto_selfie": "<file binary image max 4MB>"
  }
  ```
- **Success Response** (`201 Created`):
  ```json
  {
    "message": "Pendaftaran kejuruan berhasil dikirim dan menunggu verifikasi.",
    "data": {
      "id": 5,
      "id_kejuruan": 1,
      "nama": "Budi Santoso",
      "foto_selfie": "/storage/selfies/abc123.jpg",
      "status": "menunggu"
    }
  }
  ```

---

## 2.7 Verifikasi Keaslian Sertifikat

- **Deskripsi**: Memvalidasi nomor sertifikat resmi yang diterbitkan oleh sistem.
- **Role**: Public (Tanpa Login)
- **Endpoint**: `/api/v1/public/sertifikat/verify/:nomor`
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: application/json
  ```
- **URL Parameter**:
  - `:nomor` *(wajib, string)* — Nomor sertifikat (contoh: `SIMPEL/2026/001/0001`)
- **Query Parameter**: `-`
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  ```json
  {
    "data": {
      "nomor_sertifikat": "SIMPEL/2026/001/0001",
      "nama_siswa": "Budi Santoso",
      "nama_pelatihan": "Junior Web Developer",
      "nama_kejuruan": "Teknologi Informasi dan Komunikasi",
      "tanggal_terbit": "2026-12-14",
      "status": "terbit"
    }
  }
  ```
