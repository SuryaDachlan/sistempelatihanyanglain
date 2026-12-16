# Database SQL — SIMPEL

Folder ini berisi berkas SQL yang mengikuti skema `db_manajemen_pelatihan`.

## Berkas

| Berkas | Isi |
| --- | --- |
| `db_manajemen_pelatihan.sql` | Skema lengkap 14 tabel + data demo (6 user, 1 kejuruan, 1 SKKNI, 2 unit, 1 pelatihan, 1 kurikulum, 1 jadwal, 1 bahan, 1 siswa, 1 penilaian, 1 pembiayaan). |
| `queries.sql` | Kumpulan query umum: login, daftar data, join laporan, rekap nilai, CRUD prepared statement, dan pemeriksaan data. |

## Cara Import

```bash
# 1. Buat database (bila belum ada)
mysql -u root -e "CREATE DATABASE db_manajemen_pelatihan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Import skema + data
mysql -u root db_manajemen_pelatihan < database/sql/db_manajemen_pelatihan.sql

# 3. Jalankan query contoh (opsional)
mysql -u root db_manajemen_pelatihan < database/sql/queries.sql
```

Atau lewat phpMyAdmin: pilih database → tab **Import** → pilih berkas → **Go**.

## Struktur Tabel

| Tabel | Primary Key | Keterangan |
| --- | --- | --- |
| `users` | `id_user` | Akun & role (`Super Admin`, `Manajemen`, `Ketua Kejuruan`, `Penanggung Jawab`, `Instruktur`). |
| `kejuruan` | `id_kejuruan` | Bidang kejuruan + ketua kejuruan. |
| `skkni` | `id_skkni` | Standar kompetensi + status persetujuan. |
| `unit_kompetensi` | `id_uk` | Unit kompetensi milik SKKNI. |
| `elemen_kompetensi` | `id_elemen` | Elemen pendukung unit kompetensi. |
| `kriteria_kerja` | `id_kriteria` | Kriteria kerja per elemen. |
| `pelatihan` | `id_pelatihan` | Program pelatihan + PJ, kepala UPT, kasi PS. |
| `kurikulum` | `id_kurikulum` | Materi, jam teori/praktek, tautan unit. |
| `jadwal_pelatihan` | `id_jadwal` | Sesi jadwal, instruktur, ruangan. |
| `penggunaan_bahan` | `id_bahan` | Logistik/bahan per pelatihan. |
| `siswa` | `id_siswa` | Peserta pelatihan. |
| `penilaian` | `id_nilai` | Nilai teori/praktek/sikap & predikat. |
| `laporan_mengajar` | `id_laporan` | Laporan realisasi mengajar. |
| `pembiayaan` | `id_pembiayaan` | Rincian biaya per pelatihan/unit + sumber dana & status. |

## Catatan

- Semua foreign key memakai `ON DELETE CASCADE` untuk data turunan pelatihan, dan `ON DELETE SET NULL` untuk referensi user/unit.
- Password demo: `password` (di-hash bcrypt oleh aplikasi).
- Rumus nilai akhir: `30% teori + 50% praktek + 20% sikap`; nilai ≥ 75 = **Kompeten**.
- Berkas `queries.sql` memakai placeholder `:nama_parameter`; jalankan melalui PDO/Laravel atau ganti manual dengan nilai nyata.
