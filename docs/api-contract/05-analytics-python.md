# Modul 05 — Python Analytics Service (`FastAPI`)

Kembali ke [Pusat API Contract](../API_CONTRACT.md)

Base URL: `http://127.0.0.1:8001`

---

## 5.1 Laporan Statistik Periodik (`JSON`)

- **Deskripsi**: Mengolah data mentah dari database MySQL menggunakan Pandas dan mengembalikan laporan statistik pelatihan, kejuruan, dan presensi untuk kebutuhan admin/dinas.
- **Role**: Internal / Analytics Dashboard
- **Endpoint**: `/analytics/report`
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
    "ringkasan": {
      "total_pelatihan": 4,
      "total_siswa": 15,
      "total_presensi": 12
    },
    "pelatihan_per_status": [
      { "status": "Berjalan", "total": 2 },
      { "status": "Draft", "total": 1 }
    ]
  }
  ```

---

## 5.2 Grafik Distribusi Status Pelatihan (`PNG`)

- **Deskripsi**: Menghasilkan grafik batang distribusi status pelatihan dalam format gambar PNG menggunakan Matplotlib.
- **Role**: Internal / Analytics Dashboard
- **Endpoint**: `/analytics/charts/pelatihan.png`
- **Method**: `GET`
- **Headers**:
  ```http
  Accept: image/png
  ```
- **URL Parameter**: `-`
- **Query Parameter**: `-`
- **Request Body**: `-`
- **Success Response** (`200 OK`):
  - Binary `image/png` stream (`Content-Type: image/png`).

---

## 5.3 Grafik Proporsi Presensi (`Plotly JSON`)

- **Deskripsi**: Menghasilkan spesifikasi grafik pie/donat proporsi presensi siswa dalam format Plotly JSON untuk dirender di frontend React.
- **Role**: Internal / Analytics Dashboard
- **Endpoint**: `/analytics/charts/presensi.json`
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
        "type": "pie",
        "labels": ["Hadir", "Izin", "Sakit"],
        "values": [10, 1, 1]
      }
    ],
    "layout": {
      "title": { "text": "Proporsi Kehadiran Peserta" }
    }
  }
  ```
