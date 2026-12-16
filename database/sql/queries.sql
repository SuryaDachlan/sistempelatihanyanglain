-- =====================================================================
-- KUMPULAN QUERY UMUM - db_manajemen_pelatihan
-- Sistem Manajemen Pelatihan (SIMPEL)
--
-- Cara pakai:
--   mysql -u root db_manajemen_pelatihan
--   source database/sql/queries.sql;
--
-- Placeholder :nama_parameter dipakai untuk contoh prepared statement
-- (PDO/Laravel). Ganti dengan nilai nyata saat menjalankan manual.
-- =====================================================================

USE db_manajemen_pelatihan;

-- =====================================================================
-- 0. PEMETAAN ROLE
-- =====================================================================
-- users.role bernilai:
--   'Super Admin'      -> akses penuh, kelola user & kejuruan
--   'Manajemen'        -> view only / laporan
--   'Ketua Kejuruan'   -> buat pelatihan, tunjuk penanggung jawab
--   'Penanggung Jawab' -> kelola kurikulum, jadwal, bahan & pembiayaan
--   'Instruktur'       -> mengajar & menilai siswa (SKKNI dikelola Super Admin)
--
-- Wewenang ditentukan sepenuhnya oleh role utama; tidak ada sub_role.

SELECT 'Super Admin' AS role, 'Akses penuh' AS keterangan
UNION ALL SELECT 'Manajemen', 'View only / laporan'
UNION ALL SELECT 'Ketua Kejuruan', 'Buat pelatihan & tunjuk PJ'
UNION ALL SELECT 'Penanggung Jawab', 'Kelola modul pelatihan'
UNION ALL SELECT 'Instruktur', 'Kurikulum, jadwal, penilaian';


-- =====================================================================
-- 1. AUTENTIKASI & PENGGUNA
-- =====================================================================

-- 1.1 Login: cari akun aktif berdasarkan email (atau username)
SELECT id_user, nama_lengkap, username, email, role, status_aktif
FROM users
WHERE email = :email
  AND status_aktif = 1
LIMIT 1;

-- 1.2 Login berdasarkan username
SELECT id_user, nama_lengkap, username, email, role, status_aktif
FROM users
WHERE username = :username
  AND status_aktif = 1
LIMIT 1;

-- 1.3 Daftar semua pengguna + kejuruan
SELECT u.id_user, u.nama_lengkap, u.username, u.email, u.role,
       u.nip, u.telepon, u.status_aktif, k.nama_kejuruan
FROM users u
LEFT JOIN kejuruan k ON k.id_kejuruan = u.kejuruan_id
ORDER BY u.role, u.nama_lengkap;

-- 1.4 Daftar pengguna per role
SELECT id_user, nama_lengkap, username, email, sub_role, status_aktif
FROM users
WHERE role = :role
ORDER BY nama_lengkap;

-- 1.5 Daftar instruktur (termasuk ketua kejuruan & PJ)
SELECT id_user, nama_lengkap, role, nip, email
FROM users
WHERE role IN ('Instruktur', 'Ketua Kejuruan', 'Penanggung Jawab')
  AND status_aktif = 1
ORDER BY nama_lengkap;

-- 1.6 Statistik jumlah pengguna per role
SELECT role, COUNT(*) AS jumlah, SUM(status_aktif = 1) AS aktif
FROM users
GROUP BY role
ORDER BY jumlah DESC;


-- =====================================================================
-- 2. KEJURUAN
-- =====================================================================

-- 2.1 Daftar kejuruan + ketua kejuruan
SELECT k.id_kejuruan, k.kode_kejuruan, k.nama_kejuruan, k.deskripsi,
       u.id_user AS id_ketua, u.nama_lengkap AS nama_ketua
FROM kejuruan k
LEFT JOIN users u ON u.id_user = k.id_ketua_kejuruan
ORDER BY k.nama_kejuruan;

-- 2.2 Detail satu kejuruan + jumlah SKKNI & pelatihan
SELECT k.id_kejuruan, k.kode_kejuruan, k.nama_kejuruan, k.deskripsi,
       u.nama_lengkap AS nama_ketua,
       (SELECT COUNT(*) FROM skkni s WHERE s.id_kejuruan = k.id_kejuruan) AS jumlah_skkni,
       (SELECT COUNT(*) FROM pelatihan p WHERE p.id_kejuruan = k.id_kejuruan) AS jumlah_pelatihan,
       (SELECT COUNT(*) FROM users usr WHERE usr.kejuruan_id = k.id_kejuruan) AS jumlah_pengguna
FROM kejuruan k
LEFT JOIN users u ON u.id_user = k.id_ketua_kejuruan
WHERE k.id_kejuruan = :id_kejuruan;

-- 2.3 Kejuruan tanpa ketua
SELECT id_kejuruan, kode_kejuruan, nama_kejuruan
FROM kejuruan
WHERE id_ketua_kejuruan IS NULL;


-- =====================================================================
-- 3. SKKNI & UNIT KOMPETENSI
-- =====================================================================

-- 3.1 Daftar SKKNI + kejuruan + pembuat/penyetuju + jumlah unit
SELECT s.id_skkni, s.nomor_skkni, s.tahun, s.tentang, s.masih_berlaku,
       s.status, k.nama_kejuruan,
       c.nama_lengkap AS dibuat_oleh, a.nama_lengkap AS disetujui_oleh,
       (SELECT COUNT(*) FROM unit_kompetensi uk WHERE uk.id_skkni = s.id_skkni) AS jumlah_unit
FROM skkni s
LEFT JOIN kejuruan k ON k.id_kejuruan = s.id_kejuruan
LEFT JOIN users c ON c.id_user = s.created_by
LEFT JOIN users a ON a.id_user = s.approved_by
ORDER BY s.tahun DESC, s.nomor_skkni;

-- 3.2 SKKNI per kejuruan
SELECT id_skkni, nomor_skkni, tahun, tentang, status
FROM skkni
WHERE id_kejuruan = :id_kejuruan
ORDER BY tahun DESC;

-- 3.3 SKKNI yang menunggu persetujuan Super Admin
SELECT s.id_skkni, s.nomor_skkni, s.tentang, s.tahun,
       u.nama_lengkap AS diajukan_oleh
FROM skkni s
LEFT JOIN users u ON u.id_user = s.created_by
WHERE s.status = 'draft'
ORDER BY s.created_at ASC;

-- 3.4 Unit kompetensi per SKKNI
SELECT uk.id_uk, uk.kode_unit, uk.nama_uk, uk.jenis_kompetensi,
       uk.jenis_standar, uk.deskripsi
FROM unit_kompetensi uk
WHERE uk.id_skkni = :id_skkni
ORDER BY uk.kode_unit;

-- 3.5 Detail SKKNI lengkap dengan unit & elemen
SELECT s.nomor_skkni, s.tentang, uk.kode_unit, uk.nama_uk,
       e.nama_elemen, kk.deskripsi AS kriteria_kerja
FROM skkni s
JOIN unit_kompetensi uk ON uk.id_skkni = s.id_skkni
LEFT JOIN elemen_kompetensi e ON e.id_uk = uk.id_uk
LEFT JOIN kriteria_kerja kk ON kk.id_elemen = e.id_elemen
WHERE s.id_skkni = :id_skkni
ORDER BY uk.kode_unit, e.urutan, kk.urutan;

-- 3.6 Rekap jumlah unit kompetensi per SKKNI
SELECT s.id_skkni, s.nomor_skkni, s.tentang, COUNT(uk.id_uk) AS jumlah_unit
FROM skkni s
LEFT JOIN unit_kompetensi uk ON uk.id_skkni = s.id_skkni
GROUP BY s.id_skkni, s.nomor_skkni, s.tentang
ORDER BY jumlah_unit DESC;


-- =====================================================================
-- 4. PELATIHAN
-- =====================================================================

-- 4.1 Daftar pelatihan lengkap
SELECT p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan,
       p.tanggal_mulai, p.tanggal_selesai, p.status,
       k.nama_kejuruan, s.nomor_skkni, s.tentang AS judul_skkni,
       pj.nama_lengkap AS penanggung_jawab,
       cr.nama_lengkap AS dibuat_oleh
FROM pelatihan p
LEFT JOIN kejuruan k ON k.id_kejuruan = p.id_kejuruan
LEFT JOIN skkni s ON s.id_skkni = p.id_skkni
LEFT JOIN users pj ON pj.id_user = p.id_penanggung_jawab
LEFT JOIN users cr ON cr.id_user = p.created_by
ORDER BY p.tanggal_mulai DESC;

-- 4.2 Pelatihan yang sedang berjalan
SELECT id_pelatihan, kode_pelatihan, nama_pelatihan, tanggal_mulai, tanggal_selesai
FROM pelatihan
WHERE status = 'berjalan'
ORDER BY tanggal_mulai;

-- 4.3 Detail satu pelatihan
SELECT p.*, k.nama_kejuruan, s.nomor_skkni, s.tentang AS judul_skkni,
       pj.nama_lengkap AS penanggung_jawab,
       ku.nama_lengkap AS kepala_upt,
       ps.nama_lengkap AS kepala_kasi,
       cr.nama_lengkap AS dibuat_oleh
FROM pelatihan p
LEFT JOIN kejuruan k ON k.id_kejuruan = p.id_kejuruan
LEFT JOIN skkni s ON s.id_skkni = p.id_skkni
LEFT JOIN users pj ON pj.id_user = p.id_penanggung_jawab
LEFT JOIN users ku ON ku.id_user = p.id_kepala_upt
LEFT JOIN users ps ON ps.id_user = p.id_kasi_ps
LEFT JOIN users cr ON cr.id_user = p.created_by
WHERE p.id_pelatihan = :id_pelatihan;

-- 4.4 Instruktur pengajar per pelatihan (dari jadwal)
SELECT DISTINCT j.id_pelatihan, u.id_user, u.nama_lengkap, u.role, u.email
FROM jadwal_pelatihan j
JOIN users u ON u.id_user = j.id_instruktur
WHERE j.id_pelatihan = :id_pelatihan
ORDER BY u.nama_lengkap;

-- 4.5 Pelatihan yang diajar seorang instruktur (dari jadwal)
SELECT DISTINCT p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan
FROM jadwal_pelatihan j
JOIN pelatihan p ON p.id_pelatihan = j.id_pelatihan
WHERE j.id_instruktur = :id_user
ORDER BY p.tanggal_mulai DESC;

-- 4.6 Pelatihan yang dinilai oleh seorang instruktur
SELECT DISTINCT p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan
FROM penilaian n
JOIN pelatihan p ON p.id_pelatihan = n.id_pelatihan
WHERE n.id_instruktur = :id_user;


-- =====================================================================
-- 5. KURIKULUM, JADWAL & PENGGUNAAN BAHAN
-- =====================================================================

-- 5.1 Kurikulum per pelatihan + unit kompetensi
SELECT ku.id_kurikulum, ku.kode_materi, ku.nama_materi,
       ku.teori_jam, ku.praktek_jam, ku.total_jam, ku.uraian_materi,
       uk.kode_unit, uk.nama_uk, u.nama_lengkap AS disusun_oleh
FROM kurikulum ku
LEFT JOIN unit_kompetensi uk ON uk.id_uk = ku.id_uk
LEFT JOIN users u ON u.id_user = ku.created_by
WHERE ku.id_pelatihan = :id_pelatihan
ORDER BY ku.kode_materi;

-- 5.2 Total jam kurikulum per pelatihan
SELECT id_pelatihan, COUNT(*) AS jumlah_materi,
       SUM(teori_jam) AS total_teori, SUM(praktek_jam) AS total_praktek,
       SUM(total_jam) AS total_jam
FROM kurikulum
WHERE id_pelatihan = :id_pelatihan
GROUP BY id_pelatihan;

-- 5.3 Jadwal pelatihan lengkap
SELECT j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.sesi_jp,
       j.ruangan, j.topik, j.metode,
       ku.kode_materi, ku.nama_materi,
       i.nama_lengkap AS instruktur
FROM jadwal_pelatihan j
LEFT JOIN kurikulum ku ON ku.id_kurikulum = j.id_kurikulum
LEFT JOIN users i ON i.id_user = j.id_instruktur
WHERE j.id_pelatihan = :id_pelatihan
ORDER BY j.tanggal, j.waktu_mulai;

-- 5.4 Jadwal per instruktur
SELECT j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.ruangan,
       j.topik, p.kode_pelatihan, p.nama_pelatihan
FROM jadwal_pelatihan j
JOIN pelatihan p ON p.id_pelatihan = j.id_pelatihan
WHERE j.id_instruktur = :id_user
ORDER BY j.tanggal, j.waktu_mulai;

-- 5.5 Jadwal hari ini / mendatang
SELECT j.id_jadwal, j.tanggal, j.waktu_mulai, j.waktu_selesai,
       j.ruangan, j.topik, p.nama_pelatihan, u.nama_lengkap AS instruktur
FROM jadwal_pelatihan j
JOIN pelatihan p ON p.id_pelatihan = j.id_pelatihan
LEFT JOIN users u ON u.id_user = j.id_instruktur
WHERE j.tanggal >= CURDATE()
ORDER BY j.tanggal, j.waktu_mulai;

-- 5.6 Penggunaan bahan/logistik per pelatihan
SELECT pb.id_bahan, pb.nama_bahan_baku, pb.jumlah_pakai, pb.satuan,
       pb.kategori, pb.status, pb.spesifikasi, pb.keterangan,
       uk.kode_unit, uk.nama_uk
FROM penggunaan_bahan pb
LEFT JOIN unit_kompetensi uk ON uk.id_uk = pb.id_uk
WHERE pb.id_pelatihan = :id_pelatihan
ORDER BY pb.kategori, pb.nama_bahan_baku;

-- 5.7 Rekap penggunaan bahan seluruh pelatihan
SELECT pb.id_pelatihan, p.kode_pelatihan, pb.kategori,
       COUNT(*) AS jenis_bahan, SUM(pb.jumlah_pakai) AS total_jumlah
FROM penggunaan_bahan pb
JOIN pelatihan p ON p.id_pelatihan = pb.id_pelatihan
GROUP BY pb.id_pelatihan, p.kode_pelatihan, pb.kategori
ORDER BY p.kode_pelatihan, pb.kategori;


-- =====================================================================
-- 6. SISWA & PENILAIAN
-- =====================================================================

-- 6.1 Daftar siswa per pelatihan
SELECT id_siswa, nomor_induk, nama, email, telepon, instansi_asal
FROM siswa
WHERE id_pelatihan = :id_pelatihan
ORDER BY nama;

-- 6.2 Daftar siswa + nilai akhir
SELECT s.id_siswa, s.nomor_induk, s.nama,
       COALESCE(n.nilai_akhir, 0) AS nilai_akhir,
       COALESCE(n.predikat, 'Belum Dinilai') AS predikat
FROM siswa s
LEFT JOIN penilaian n ON n.id_siswa = s.id_siswa
WHERE s.id_pelatihan = :id_pelatihan
ORDER BY s.nama;

-- 6.3 Nilai lengkap per pelatihan
SELECT n.id_nilai, s.nomor_induk, s.nama AS nama_siswa,
       ku.kode_materi, ku.nama_materi,
       n.nilai_teori, n.nilai_praktek, n.nilai_sikap, n.nilai_akhir,
       n.predikat, i.nama_lengkap AS instruktur, n.catatan
FROM penilaian n
LEFT JOIN siswa s ON s.id_siswa = n.id_siswa
LEFT JOIN kurikulum ku ON ku.id_kurikulum = n.id_kurikulum
LEFT JOIN users i ON i.id_user = n.id_instruktur
WHERE n.id_pelatihan = :id_pelatihan
ORDER BY s.nama, ku.kode_materi;

-- 6.4 Hitung ulang nilai akhir (30% teori + 50% praktek + 20% sikap)
SELECT id_nilai,
       ROUND((nilai_teori * 0.30) + (nilai_praktek * 0.50) + (nilai_sikap * 0.20), 2) AS nilai_hitung,
       nilai_akhir
FROM penilaian
WHERE id_nilai = :id_nilai;

-- 6.5 Rekap kelulusan per pelatihan (KKM 75)
SELECT p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan,
       COUNT(n.id_nilai) AS jumlah_dinilai,
       SUM(n.nilai_akhir >= 75) AS kompeten,
       SUM(n.nilai_akhir < 75) AS belum_kompeten,
       ROUND(AVG(n.nilai_akhir), 2) AS rata_rata
FROM pelatihan p
LEFT JOIN penilaian n ON n.id_pelatihan = p.id_pelatihan
GROUP BY p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan
ORDER BY p.kode_pelatihan;

-- 6.6 Siswa yang belum kompeten
SELECT p.kode_pelatihan, s.nomor_induk, s.nama, n.nilai_akhir, n.predikat
FROM penilaian n
JOIN siswa s ON s.id_siswa = n.id_siswa
JOIN pelatihan p ON p.id_pelatihan = n.id_pelatihan
WHERE n.nilai_akhir < 75
ORDER BY n.nilai_akhir ASC;

-- 6.7 Nilai rata-rata per materi dalam satu pelatihan
SELECT ku.kode_materi, ku.nama_materi,
       ROUND(AVG(n.nilai_akhir), 2) AS rata_rata,
       COUNT(n.id_nilai) AS jumlah_penilaian
FROM penilaian n
JOIN kurikulum ku ON ku.id_kurikulum = n.id_kurikulum
WHERE n.id_pelatihan = :id_pelatihan
GROUP BY ku.id_kurikulum, ku.kode_materi, ku.nama_materi
ORDER BY ku.kode_materi;


-- =====================================================================
-- 7. DASHBOARD & LAPORAN
-- =====================================================================

-- 7.1 Ringkasan jumlah data
SELECT
    (SELECT COUNT(*) FROM users WHERE status_aktif = 1) AS total_pengguna,
    (SELECT COUNT(*) FROM kejuruan) AS total_kejuruan,
    (SELECT COUNT(*) FROM skkni) AS total_skkni,
    (SELECT COUNT(*) FROM unit_kompetensi) AS total_unit_kompetensi,
    (SELECT COUNT(*) FROM pelatihan) AS total_pelatihan,
    (SELECT COUNT(*) FROM pelatihan WHERE status = 'berjalan') AS pelatihan_berjalan,
    (SELECT COUNT(*) FROM siswa) AS total_siswa,
    (SELECT COUNT(*) FROM penilaian) AS total_penilaian;

-- 7.2 Beban jam mengajar per instruktur
SELECT u.id_user, u.nama_lengkap,
       COUNT(j.id_jadwal) AS jumlah_sesi,
       COALESCE(SUM(j.sesi_jp), 0) AS total_jp
FROM users u
LEFT JOIN jadwal_pelatihan j ON j.id_instruktur = u.id_user
WHERE u.role IN ('Instruktur', 'Ketua Kejuruan', 'Penanggung Jawab')
GROUP BY u.id_user, u.nama_lengkap
ORDER BY total_jp DESC;

-- 7.3 Pelatihan dengan jumlah peserta terbanyak
SELECT p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan,
       COUNT(s.id_siswa) AS jumlah_peserta
FROM pelatihan p
LEFT JOIN siswa s ON s.id_pelatihan = p.id_pelatihan
GROUP BY p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan
ORDER BY jumlah_peserta DESC;

-- 7.4 Laporan mengajar per instruktur
SELECT lm.id_laporan, lm.tanggal_mengajar, lm.rincian_pelaksanaan,
       p.kode_pelatihan, p.nama_pelatihan, u.nama_lengkap AS instruktur
FROM laporan_mengajar lm
JOIN pelatihan p ON p.id_pelatihan = lm.id_pelatihan
LEFT JOIN users u ON u.id_user = lm.id_instruktur
ORDER BY lm.tanggal_mengajar DESC;

-- 7.5 Rincian pembiayaan per pelatihan
SELECT pb.id_pembiayaan, pb.uraian, pb.kategori, pb.jumlah, pb.satuan,
       pb.harga_satuan, pb.total_biaya, pb.sumber_dana, pb.status,
       p.kode_pelatihan, p.nama_pelatihan, uk.kode_unit
FROM pembiayaan pb
JOIN pelatihan p ON p.id_pelatihan = pb.id_pelatihan
LEFT JOIN unit_kompetensi uk ON uk.id_uk = pb.id_uk
WHERE pb.id_pelatihan = :id_pelatihan
ORDER BY pb.kategori, pb.uraian;

-- 7.6 Rekap total pembiayaan per pelatihan
SELECT p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan,
       COUNT(pb.id_pembiayaan) AS jumlah_item,
       COALESCE(SUM(pb.total_biaya), 0) AS total_biaya
FROM pelatihan p
LEFT JOIN pembiayaan pb ON pb.id_pelatihan = p.id_pelatihan
GROUP BY p.id_pelatihan, p.kode_pelatihan, p.nama_pelatihan
ORDER BY total_biaya DESC;


-- =====================================================================
-- 8. CONTOH CRUD (PREPARED STATEMENT)
-- =====================================================================

-- 8.1 Tambah pengguna
INSERT INTO users (nama_lengkap, username, password, role,
                   kejuruan_id, email, nip, telepon, status_aktif,
                   created_at, updated_at)
VALUES (:nama_lengkap, :username, :password_hash, :role,
        :kejuruan_id, :email, :nip, :telepon, 1, NOW(), NOW());

-- 8.2 Ubah pengguna
UPDATE users
SET nama_lengkap = :nama_lengkap,
    email = :email,
    role = :role,
    kejuruan_id = :kejuruan_id,
    status_aktif = :status_aktif,
    updated_at = NOW()
WHERE id_user = :id_user;

-- 8.3 Nonaktifkan pengguna (soft delete manual)
UPDATE users SET status_aktif = 0, updated_at = NOW() WHERE id_user = :id_user;

-- 8.4 Hapus pengguna permanen
DELETE FROM users WHERE id_user = :id_user;

-- 8.5 Tambah kejuruan
INSERT INTO kejuruan (kode_kejuruan, nama_kejuruan, deskripsi,
                      id_ketua_kejuruan, created_at, updated_at)
VALUES (:kode_kejuruan, :nama_kejuruan, :deskripsi,
        :id_ketua_kejuruan, NOW(), NOW());

-- 8.6 Ubah kejuruan
UPDATE kejuruan
SET kode_kejuruan = :kode_kejuruan,
    nama_kejuruan = :nama_kejuruan,
    deskripsi = :deskripsi,
    id_ketua_kejuruan = :id_ketua_kejuruan,
    updated_at = NOW()
WHERE id_kejuruan = :id_kejuruan;

-- 8.7 Hapus kejuruan
DELETE FROM kejuruan WHERE id_kejuruan = :id_kejuruan;

-- 8.8 Tambah SKKNI
INSERT INTO skkni (nomor_skkni, tahun, tentang, masih_berlaku, id_kejuruan,
                   deskripsi, status, created_by, approved_by, created_at, updated_at)
VALUES (:nomor_skkni, :tahun, :tentang, 'Berlaku', :id_kejuruan,
        :deskripsi, 'draft', :created_by, NULL, NOW(), NOW());

-- 8.9 Setujui SKKNI
UPDATE skkni
SET status = 'disetujui', masih_berlaku = 'Berlaku',
    approved_by = :approved_by, updated_at = NOW()
WHERE id_skkni = :id_skkni;

-- 8.10 Hapus SKKNI
DELETE FROM skkni WHERE id_skkni = :id_skkni;

-- 8.11 Tambah unit kompetensi
INSERT INTO unit_kompetensi (id_skkni, kode_unit, nama_uk, jenis_kompetensi,
                             jenis_standar, deskripsi, created_at, updated_at)
VALUES (:id_skkni, :kode_unit, :nama_uk, :jenis_kompetensi,
        :jenis_standar, :deskripsi, NOW(), NOW());

-- 8.12 Ubah unit kompetensi
UPDATE unit_kompetensi
SET kode_unit = :kode_unit,
    nama_uk = :nama_uk,
    jenis_kompetensi = :jenis_kompetensi,
    jenis_standar = :jenis_standar,
    deskripsi = :deskripsi,
    updated_at = NOW()
WHERE id_uk = :id_uk;

-- 8.13 Hapus unit kompetensi
DELETE FROM unit_kompetensi WHERE id_uk = :id_uk;

-- 8.14 Tambah pelatihan
INSERT INTO pelatihan (kode_pelatihan, nama_pelatihan, id_kejuruan, id_skkni,
                       id_penanggung_jawab, deskripsi, tanggal_mulai,
                       tanggal_selesai, status, created_by, created_at, updated_at)
VALUES (:kode_pelatihan, :nama_pelatihan, :id_kejuruan, :id_skkni,
        :id_penanggung_jawab, :deskripsi, :tanggal_mulai,
        :tanggal_selesai, 'draft', :created_by, NOW(), NOW());

-- 8.15 Ubah pelatihan
UPDATE pelatihan
SET nama_pelatihan = :nama_pelatihan,
    id_kejuruan = :id_kejuruan,
    id_skkni = :id_skkni,
    id_penanggung_jawab = :id_penanggung_jawab,
    deskripsi = :deskripsi,
    tanggal_mulai = :tanggal_mulai,
    tanggal_selesai = :tanggal_selesai,
    status = :status,
    updated_at = NOW()
WHERE id_pelatihan = :id_pelatihan;

-- 8.16 Hapus pelatihan (relasi anak ikut terhapus via ON DELETE CASCADE)
DELETE FROM pelatihan WHERE id_pelatihan = :id_pelatihan;

-- 8.17 Tambah pembiayaan
INSERT INTO pembiayaan (id_pelatihan, id_uk, uraian, kategori, jumlah, satuan,
                        harga_satuan, total_biaya, sumber_dana, status,
                        keterangan, created_at, updated_at)
VALUES (:id_pelatihan, :id_uk, :uraian, :kategori, :jumlah, :satuan,
        :harga_satuan, (:jumlah * :harga_satuan), :sumber_dana, :status,
        :keterangan, NOW(), NOW());

-- 8.18 Hapus pembiayaan
DELETE FROM pembiayaan WHERE id_pembiayaan = :id_pembiayaan;

-- 8.19 Tambah kurikulum
INSERT INTO kurikulum (id_pelatihan, id_uk, kode_materi, nama_materi,
                       teori_jam, praktek_jam, total_jam, uraian_materi,
                       created_by, created_at, updated_at)
VALUES (:id_pelatihan, :id_uk, :kode_materi, :nama_materi,
        :teori_jam, :praktek_jam, (:teori_jam + :praktek_jam), :uraian_materi,
        :created_by, NOW(), NOW());

-- 8.20 Ubah kurikulum
UPDATE kurikulum
SET id_uk = :id_uk,
    kode_materi = :kode_materi,
    nama_materi = :nama_materi,
    teori_jam = :teori_jam,
    praktek_jam = :praktek_jam,
    total_jam = (:teori_jam + :praktek_jam),
    uraian_materi = :uraian_materi,
    updated_at = NOW()
WHERE id_kurikulum = :id_kurikulum;

-- 8.21 Hapus kurikulum
DELETE FROM kurikulum WHERE id_kurikulum = :id_kurikulum;

-- 8.22 Tambah jadwal
INSERT INTO jadwal_pelatihan (id_pelatihan, id_kurikulum, id_instruktur,
                              tanggal, waktu_mulai, waktu_selesai, sesi_jp,
                              ruangan, topik, metode, created_at, updated_at)
VALUES (:id_pelatihan, :id_kurikulum, :id_instruktur,
        :tanggal, :waktu_mulai, :waktu_selesai, :sesi_jp,
        :ruangan, :topik, :metode, NOW(), NOW());

-- 8.23 Ubah jadwal
UPDATE jadwal_pelatihan
SET id_kurikulum = :id_kurikulum,
    id_instruktur = :id_instruktur,
    tanggal = :tanggal,
    waktu_mulai = :waktu_mulai,
    waktu_selesai = :waktu_selesai,
    sesi_jp = :sesi_jp,
    ruangan = :ruangan,
    topik = :topik,
    metode = :metode,
    updated_at = NOW()
WHERE id_jadwal = :id_jadwal;

-- 8.24 Hapus jadwal
DELETE FROM jadwal_pelatihan WHERE id_jadwal = :id_jadwal;

-- 8.25 Tambah bahan/logistik
INSERT INTO penggunaan_bahan (id_pelatihan, id_uk, nama_bahan_baku, jumlah_pakai,
                              kategori, satuan, spesifikasi, status, keterangan,
                              created_at, updated_at)
VALUES (:id_pelatihan, :id_uk, :nama_bahan_baku, :jumlah_pakai,
        :kategori, :satuan, :spesifikasi, 'diajukan', :keterangan,
        NOW(), NOW());

-- 8.26 Ubah bahan/logistik
UPDATE penggunaan_bahan
SET nama_bahan_baku = :nama_bahan_baku,
    jumlah_pakai = :jumlah_pakai,
    kategori = :kategori,
    satuan = :satuan,
    spesifikasi = :spesifikasi,
    status = :status,
    keterangan = :keterangan,
    updated_at = NOW()
WHERE id_bahan = :id_bahan;

-- 8.27 Hapus bahan/logistik
DELETE FROM penggunaan_bahan WHERE id_bahan = :id_bahan;

-- 8.28 Daftarkan siswa
INSERT INTO siswa (id_pelatihan, nomor_induk, nama, email, telepon,
                   instansi_asal, created_at, updated_at)
VALUES (:id_pelatihan, :nomor_induk, :nama, :email, :telepon,
        :instansi_asal, NOW(), NOW());

-- 8.29 Ubah data siswa
UPDATE siswa
SET nama = :nama,
    email = :email,
    telepon = :telepon,
    instansi_asal = :instansi_asal,
    updated_at = NOW()
WHERE id_siswa = :id_siswa;

-- 8.30 Hapus siswa
DELETE FROM siswa WHERE id_siswa = :id_siswa;

-- 8.31 Simpan penilaian (nilai akhir dihitung aplikasi:
--      30% teori + 50% praktek + 20% sikap; >= 75 Kompeten)
INSERT INTO penilaian (id_pelatihan, id_siswa, id_kurikulum, id_instruktur,
                       nama_peserta, nilai_teori, nilai_praktek, nilai_sikap,
                       nilai_akhir, predikat, catatan, created_at, updated_at)
VALUES (:id_pelatihan, :id_siswa, :id_kurikulum, :id_instruktur,
        :nama_peserta, :nilai_teori, :nilai_praktek, :nilai_sikap,
        ROUND((:nilai_teori * 0.30) + (:nilai_praktek * 0.50) + (:nilai_sikap * 0.20), 2),
        IF(((:nilai_teori * 0.30) + (:nilai_praktek * 0.50) + (:nilai_sikap * 0.20)) >= 75,
           'Kompeten', 'Belum Kompeten'),
        :catatan, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    nilai_teori = VALUES(nilai_teori),
    nilai_praktek = VALUES(nilai_praktek),
    nilai_sikap = VALUES(nilai_sikap),
    nilai_akhir = VALUES(nilai_akhir),
    predikat = VALUES(predikat),
    catatan = VALUES(catatan),
    updated_at = NOW();

-- 8.32 Hapus penilaian
DELETE FROM penilaian WHERE id_nilai = :id_nilai;


-- =====================================================================
-- 9. PEMELIHARAAN
-- =====================================================================

-- 9.1 Cek pelanggaran foreign key
SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'db_manajemen_pelatihan'
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

-- 9.2 Cek duplikat nomor induk siswa
SELECT nomor_induk, COUNT(*) AS jumlah
FROM siswa
GROUP BY nomor_induk
HAVING COUNT(*) > 1;

-- 9.3 Cek pelatihan tanpa penanggung jawab
SELECT id_pelatihan, kode_pelatihan, nama_pelatihan
FROM pelatihan
WHERE id_penanggung_jawab IS NULL;

-- 9.4 Cek siswa tanpa nilai
SELECT s.id_siswa, s.nomor_induk, s.nama, s.id_pelatihan
FROM siswa s
LEFT JOIN penilaian n ON n.id_siswa = s.id_siswa
WHERE n.id_nilai IS NULL;

-- 9.5 Backup cepat data inti (buat tabel arsip)
CREATE TABLE IF NOT EXISTS arsip_penilaian AS
SELECT * FROM penilaian WHERE 1 = 0;

INSERT INTO arsip_penilaian
SELECT * FROM penilaian
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
