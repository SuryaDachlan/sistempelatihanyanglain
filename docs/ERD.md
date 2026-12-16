# Entity Relationship Diagram (ERD) — SIMPEL

```mermaid
erDiagram
    USERS ||--o{ PENUGASAN : "memiliki"
    USERS ||--o{ KEJURUAN : "ketua_kejuruan"
    KEJURUAN ||--o{ SKKNI : "memiliki"
    KEJURUAN ||--o{ PELATIHAN : "membawahi"
    SKKNI ||--o{ UNIT_KOMPETENSI : "terdiri_dari"
    UNIT_KOMPETENSI ||--o{ ELEMEN_KOMPETENSI : "memiliki"
    ELEMEN_KOMPETENSI ||--o{ KRITERIA_KERJA : "memiliki"
    PELATIHAN ||--o{ KURIKULUM : "memiliki"
    PELATIHAN ||--o{ JADWAL_PELATIHAN : "memiliki"
    PELATIHAN ||--o{ PENGGUNAAN_BAHAN : "membutuhkan"
    PELATIHAN ||--o{ SISWA : "diikuti_oleh"
    PELATIHAN ||--o{ PENDAFTARAN : "menerima"
    SISWA ||--o{ PENILAIAN_KUK : "dinilai"
    SISWA ||--o{ PRESENSI : "mencatat"
    JADWAL_PELATIHAN ||--o{ PRESENSI : "sesi"
    PELATIHAN ||--o{ SERTIFIKAT : "menerbitkan"
    SISWA ||--o{ SERTIFIKAT : "memperoleh"
```
