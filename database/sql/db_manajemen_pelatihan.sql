-- =====================================================================
-- Database : db_manajemen_pelatihan
-- Deskripsi: Skema & data contoh Sistem Manajemen Pelatihan (SIMPEL)
-- Dibuat   : 2026-11-13 15:29:02
-- Catatan  : Import dengan `mysql -u root db_manajemen_pelatihan < file.sql`
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Tabel: users
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Super Admin','Manajemen','Ketua Kejuruan','Penanggung Jawab','Instruktur') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Instruktur',
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kejuruan_id` int DEFAULT NULL,
  `nip` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telepon` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_kejuruan_id_index` (`kejuruan_id`),
  CONSTRAINT `users_kejuruan_id_foreign` FOREIGN KEY (`kejuruan_id`) REFERENCES `kejuruan` (`id_kejuruan`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('1', 'Super Admin', 'Super Admin', '$2y$12$F8fJwwe0pngcXw80V3rfz.ogym7pJ0b5KYWXJz21TfPRmNudcr2oS', 'Super Admin', '1', 'superadmin@simpel.test', NULL, '198001012005011001', '081200000001', NULL, NULL, '2026-11-11 20:32:45', '2026-11-13 15:28:42');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('2', 'Budi Ketua Kejuruan', 'Budi Ketua Kejuruan', '$2y$12$Yd0w5ojlwUiyaGOhtkEQGOrxdG/MxLbYQebn9C12uE0QbdQgPb6uq', 'Ketua Kejuruan', '1', 'ketua@simpel.test', '1', '198202022006021002', '081200000002', NULL, NULL, '2026-11-11 20:32:46', '2026-11-13 15:28:42');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('3', 'Sari Penanggung Jawab', 'Sari Penanggung Jawab', '$2y$12$c0HLtFLqFZRqA5Ej1LTdf.3Db9Wkjx2Ceb2vxzR2t2Gumj.C6yYvi', 'Penanggung Jawab', '1', 'pj@simpel.test', '1', '198403032007031003', '081200000003', NULL, NULL, '2026-11-11 20:32:46', '2026-11-13 15:28:42');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('4', 'Andi Pengelola Pelatihan', 'Andi Pengelola Pelatihan', '$2y$12$xD8BCbKMaXMEINSc.n.K4OnGtcnpRaVnfgqhvJtB7RFB2BM5xZ0FG', 'Instruktur', '1', 'tim@simpel.test', '1', '198604042008041004', '081200000004', NULL, NULL, '2026-11-11 20:32:46', '2026-11-13 15:28:42');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('5', 'Rina Instruktur', 'Rina Instruktur', '$2y$12$M0RxTiYLf22.CcxHYeZe.OgkEtjwfTDbfjc57rmqGUIgoL26TRpfS', 'Instruktur', '1', 'instruktur@simpel.test', '1', '198805052009051005', '081200000005', NULL, NULL, '2026-11-11 20:32:47', '2026-11-13 15:28:43');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('6', 'Dewi Manajemen', 'Dewi Manajemen', '$2y$12$Y18kn2GTYInicBLcZdcQ7eKaSyFy7Nix85MIolarxTnwWY0fUsk9O', 'Manajemen', '1', 'manajemen@simpel.test', NULL, '198006062010061006', '081200000006', NULL, NULL, '2026-11-11 20:32:47', '2026-11-13 15:28:43');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('7', 'Hendra Wijaya', 'Hendra Wijaya', '$2y$12$F8fJwwe0pngcXw80V3rfz.ogym7pJ0b5KYWXJz21TfPRmNudcr2oS', 'Manajemen', '1', 'kepalaupt@simpel.test', NULL, '197505052000051007', '081200000007', NULL, NULL, '2026-11-11 20:32:47', '2026-11-13 15:28:43');
INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`, `email`, `kejuruan_id`, `nip`, `telepon`, `email_verified_at`, `remember_token`, `created_at`, `updated_at`) VALUES ('8', 'Gita Prameswari', 'Gita Prameswari', '$2y$12$F8fJwwe0pngcXw80V3rfz.ogym7pJ0b5KYWXJz21TfPRmNudcr2oS', 'Manajemen', '1', 'kepalakasi@simpel.test', NULL, '197907072001071008', '081200000008', NULL, NULL, '2026-11-11 20:32:47', '2026-11-13 15:28:43');

-- ---------------------------------------------------------------------
-- Tabel: kejuruan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `kejuruan`;
CREATE TABLE `kejuruan` (
  `id_kejuruan` int NOT NULL AUTO_INCREMENT,
  `nama_kejuruan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_ketua_kejuruan` int DEFAULT NULL,
  `kode_kejuruan` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_kejuruan`),
  UNIQUE KEY `kejuruan_kode_kejuruan_unique` (`kode_kejuruan`),
  KEY `kejuruan_id_ketua_kejuruan_index` (`id_ketua_kejuruan`),
  CONSTRAINT `kejuruan_id_ketua_kejuruan_foreign` FOREIGN KEY (`id_ketua_kejuruan`) REFERENCES `users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kejuruan` (`id_kejuruan`, `nama_kejuruan`, `id_ketua_kejuruan`, `kode_kejuruan`, `deskripsi`, `created_at`, `updated_at`) VALUES ('1', 'Teknologi Informasi dan Komunikasi', '2', 'TIK-01', 'Kejuruan bidang pengembangan perangkat lunak dan jaringan.', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: skkni
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `skkni`;
CREATE TABLE `skkni` (
  `id_skkni` int NOT NULL AUTO_INCREMENT,
  `nomor_skkni` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` year NOT NULL,
  `tentang` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `masih_berlaku` enum('Berlaku','Tidak Berlaku') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Berlaku',
  `id_kejuruan` int DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_skkni`),
  KEY `skkni_id_kejuruan_index` (`id_kejuruan`),
  KEY `skkni_created_by_index` (`created_by`),
  KEY `skkni_approved_by_index` (`approved_by`),
  CONSTRAINT `skkni_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `skkni_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `skkni_id_kejuruan_foreign` FOREIGN KEY (`id_kejuruan`) REFERENCES `kejuruan` (`id_kejuruan`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `skkni` (`id_skkni`, `nomor_skkni`, `tahun`, `tentang`, `masih_berlaku`, `id_kejuruan`, `deskripsi`, `status`, `created_by`, `approved_by`, `created_at`, `updated_at`) VALUES ('1', 'SKKNI-TIK-001', '2024', 'Junior Web Developer', 'Berlaku', '1', 'Standar kompetensi kerja nasional Indonesia bidang pengembangan web.', 'disetujui', '5', '1', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: unit_kompetensi
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `unit_kompetensi`;
CREATE TABLE `unit_kompetensi` (
  `id_uk` int NOT NULL AUTO_INCREMENT,
  `id_skkni` int DEFAULT NULL,
  `nama_uk` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kompetensi` enum('Unit Kompetensi','Non Unit Kompetensi') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unit Kompetensi',
  `kode_unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_standar` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_uk`),
  KEY `unit_kompetensi_id_skkni_index` (`id_skkni`),
  CONSTRAINT `unit_kompetensi_id_skkni_foreign` FOREIGN KEY (`id_skkni`) REFERENCES `skkni` (`id_skkni`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `unit_kompetensi` (`id_uk`, `id_skkni`, `nama_uk`, `jenis_kompetensi`, `kode_unit`, `jenis_standar`, `deskripsi`, `created_at`, `updated_at`) VALUES ('1', '1', 'Menggunakan Struktur Data', 'Unit Kompetensi', 'J.620100.001.01', 'Inti', 'Menerapkan struktur data pada program aplikasi.', '2026-11-11 20:32:47', '2026-11-11 20:32:47');
INSERT INTO `unit_kompetensi` (`id_uk`, `id_skkni`, `nama_uk`, `jenis_kompetensi`, `kode_unit`, `jenis_standar`, `deskripsi`, `created_at`, `updated_at`) VALUES ('2', '1', 'Mengimplementasikan User Interface', 'Unit Kompetensi', 'J.620100.002.01', 'Inti', 'Membangun antarmuka aplikasi sesuai rancangan.', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: elemen_kompetensi
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `elemen_kompetensi`;
CREATE TABLE `elemen_kompetensi` (
  `id_elemen` int NOT NULL AUTO_INCREMENT,
  `id_uk` int NOT NULL,
  `nama_elemen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_elemen`),
  KEY `elemen_kompetensi_id_uk_index` (`id_uk`),
  CONSTRAINT `elemen_kompetensi_id_uk_foreign` FOREIGN KEY (`id_uk`) REFERENCES `unit_kompetensi` (`id_uk`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: kriteria_kerja
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `kriteria_kerja`;
CREATE TABLE `kriteria_kerja` (
  `id_kriteria` int NOT NULL AUTO_INCREMENT,
  `id_elemen` int NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_kriteria`),
  KEY `kriteria_kerja_id_elemen_index` (`id_elemen`),
  CONSTRAINT `kriteria_kerja_id_elemen_foreign` FOREIGN KEY (`id_elemen`) REFERENCES `elemen_kompetensi` (`id_elemen`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: pelatihan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `pelatihan`;
CREATE TABLE `pelatihan` (
  `id_pelatihan` int NOT NULL AUTO_INCREMENT,
  `nama_pelatihan` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kejuruan` int NOT NULL,
  `id_penanggung_jawab` int DEFAULT NULL,
  `id_kepala_upt` int DEFAULT NULL,
  `id_kasi_ps` int DEFAULT NULL,
  `id_skkni` int DEFAULT NULL,
  `kode_pelatihan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_pelatihan`),
  UNIQUE KEY `pelatihan_kode_pelatihan_unique` (`kode_pelatihan`),
  KEY `pelatihan_id_kejuruan_index` (`id_kejuruan`),
  KEY `pelatihan_id_penanggung_jawab_index` (`id_penanggung_jawab`),
  KEY `pelatihan_id_skkni_index` (`id_skkni`),
  KEY `pelatihan_created_by_index` (`created_by`),
  KEY `pelatihan_id_kepala_upt_foreign` (`id_kepala_upt`),
  KEY `pelatihan_id_kasi_ps_foreign` (`id_kasi_ps`),
  CONSTRAINT `pelatihan_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `pelatihan_id_kasi_ps_foreign` FOREIGN KEY (`id_kasi_ps`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `pelatihan_id_kejuruan_foreign` FOREIGN KEY (`id_kejuruan`) REFERENCES `kejuruan` (`id_kejuruan`) ON DELETE CASCADE,
  CONSTRAINT `pelatihan_id_kepala_upt_foreign` FOREIGN KEY (`id_kepala_upt`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `pelatihan_id_penanggung_jawab_foreign` FOREIGN KEY (`id_penanggung_jawab`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `pelatihan_id_skkni_foreign` FOREIGN KEY (`id_skkni`) REFERENCES `skkni` (`id_skkni`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pelatihan` (`id_pelatihan`, `nama_pelatihan`, `id_kejuruan`, `id_penanggung_jawab`, `id_kepala_upt`, `id_kasi_ps`, `id_skkni`, `kode_pelatihan`, `deskripsi`, `tanggal_mulai`, `tanggal_selesai`, `status`, `created_by`, `created_at`, `updated_at`) VALUES ('1', 'Pelatihan Junior Web Developer Angkatan 1', '1', '3', '7', '8', '1', 'PLT-2026-001', 'Pelatihan intensif 40 jam untuk calon web developer.', '2026-11-01', '2027-01-13', 'berjalan', '2', '2026-11-11 20:32:47', '2026-11-13 15:27:51');

-- ---------------------------------------------------------------------
-- Tabel: kurikulum
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `kurikulum`;
CREATE TABLE `kurikulum` (
  `id_kurikulum` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `id_uk` int DEFAULT NULL,
  `uraian_materi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_materi` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_materi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `teori_jam` smallint unsigned NOT NULL DEFAULT '0',
  `praktek_jam` smallint unsigned NOT NULL DEFAULT '0',
  `total_jam` smallint unsigned NOT NULL DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_kurikulum`),
  KEY `kurikulum_id_pelatihan_index` (`id_pelatihan`),
  KEY `kurikulum_id_uk_index` (`id_uk`),
  KEY `kurikulum_created_by_index` (`created_by`),
  CONSTRAINT `kurikulum_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `kurikulum_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE,
  CONSTRAINT `kurikulum_id_uk_foreign` FOREIGN KEY (`id_uk`) REFERENCES `unit_kompetensi` (`id_uk`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kurikulum` (`id_kurikulum`, `id_pelatihan`, `id_uk`, `uraian_materi`, `kode_materi`, `nama_materi`, `teori_jam`, `praktek_jam`, `total_jam`, `created_by`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Array, linked list, stack, dan queue.', 'MAT-01', 'Dasar Struktur Data', '4', '8', '12', '4', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: jadwal_pelatihan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `jadwal_pelatihan`;
CREATE TABLE `jadwal_pelatihan` (
  `id_jadwal` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `sesi_jp` int NOT NULL DEFAULT '0',
  `waktu_mulai` time NOT NULL,
  `waktu_selesai` time NOT NULL,
  `tanggal` date DEFAULT NULL,
  `ruangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `topik` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metode` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_kurikulum` int DEFAULT NULL,
  `id_instruktur` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_jadwal`),
  KEY `jadwal_pelatihan_id_pelatihan_index` (`id_pelatihan`),
  KEY `jadwal_pelatihan_id_kurikulum_index` (`id_kurikulum`),
  KEY `jadwal_pelatihan_id_instruktur_index` (`id_instruktur`),
  CONSTRAINT `jadwal_pelatihan_id_instruktur_foreign` FOREIGN KEY (`id_instruktur`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `jadwal_pelatihan_id_kurikulum_foreign` FOREIGN KEY (`id_kurikulum`) REFERENCES `kurikulum` (`id_kurikulum`) ON DELETE SET NULL,
  CONSTRAINT `jadwal_pelatihan_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `jadwal_pelatihan` (`id_jadwal`, `id_pelatihan`, `sesi_jp`, `waktu_mulai`, `waktu_selesai`, `tanggal`, `ruangan`, `topik`, `metode`, `id_kurikulum`, `id_instruktur`, `created_at`, `updated_at`) VALUES ('1', '1', '4', '08:00:00', '12:00:00', '2026-11-20', 'Lab Komputer 1', 'Praktik Struktur Data', 'Praktik', '1', '5', '2026-11-11 20:32:47', '2026-11-13 15:28:12');

-- ---------------------------------------------------------------------
-- Tabel: penggunaan_bahan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `penggunaan_bahan`;
CREATE TABLE `penggunaan_bahan` (
  `id_bahan` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `id_uk` int DEFAULT NULL,
  `nama_bahan_baku` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_pakai` int NOT NULL DEFAULT '1',
  `kategori` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `spesifikasi` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'diajukan',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_bahan`),
  KEY `penggunaan_bahan_id_pelatihan_index` (`id_pelatihan`),
  KEY `penggunaan_bahan_id_uk_index` (`id_uk`),
  CONSTRAINT `penggunaan_bahan_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE,
  CONSTRAINT `penggunaan_bahan_id_uk_foreign` FOREIGN KEY (`id_uk`) REFERENCES `unit_kompetensi` (`id_uk`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `penggunaan_bahan` (`id_bahan`, `id_pelatihan`, `id_uk`, `nama_bahan_baku`, `jumlah_pakai`, `kategori`, `satuan`, `spesifikasi`, `status`, `keterangan`, `created_at`, `updated_at`) VALUES ('1', '1', NULL, 'Laptop Peserta', '20', 'alat', 'unit', 'RAM 8GB, SSD 256GB', 'tersedia', 'Disiapkan oleh laboratorium.', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: siswa
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `siswa`;
CREATE TABLE `siswa` (
  `id_siswa` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `nomor_induk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telepon` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instansi_asal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_siswa`),
  UNIQUE KEY `siswa_nomor_induk_unique` (`nomor_induk`),
  KEY `siswa_id_pelatihan_index` (`id_pelatihan`),
  CONSTRAINT `siswa_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `siswa` (`id_siswa`, `id_pelatihan`, `nomor_induk`, `nama`, `email`, `telepon`, `instansi_asal`, `created_at`, `updated_at`) VALUES ('1', '1', 'SISWA-001', 'Fajar Peserta', 'fajar@example.com', '081300000001', 'SMK Negeri 1', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: penilaian
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `penilaian`;
CREATE TABLE `penilaian` (
  `id_nilai` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `nama_peserta` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_akhir` decimal(5,2) NOT NULL DEFAULT '0.00',
  `id_siswa` int DEFAULT NULL,
  `id_kurikulum` int DEFAULT NULL,
  `id_instruktur` int DEFAULT NULL,
  `nilai_teori` decimal(5,2) NOT NULL DEFAULT '0.00',
  `nilai_praktek` decimal(5,2) NOT NULL DEFAULT '0.00',
  `nilai_sikap` decimal(5,2) NOT NULL DEFAULT '0.00',
  `predikat` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_nilai`),
  UNIQUE KEY `penilaian_id_siswa_id_kurikulum_unique` (`id_siswa`,`id_kurikulum`),
  KEY `penilaian_id_pelatihan_index` (`id_pelatihan`),
  KEY `penilaian_id_kurikulum_index` (`id_kurikulum`),
  KEY `penilaian_id_instruktur_index` (`id_instruktur`),
  CONSTRAINT `penilaian_id_instruktur_foreign` FOREIGN KEY (`id_instruktur`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `penilaian_id_kurikulum_foreign` FOREIGN KEY (`id_kurikulum`) REFERENCES `kurikulum` (`id_kurikulum`) ON DELETE CASCADE,
  CONSTRAINT `penilaian_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE,
  CONSTRAINT `penilaian_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `penilaian` (`id_nilai`, `id_pelatihan`, `nama_peserta`, `nilai_akhir`, `id_siswa`, `id_kurikulum`, `id_instruktur`, `nilai_teori`, `nilai_praktek`, `nilai_sikap`, `predikat`, `catatan`, `created_at`, `updated_at`) VALUES ('1', '1', 'Fajar Peserta', '88.10', '1', '1', '5', '85.00', '90.00', '88.00', 'Kompeten', 'Peserta aktif dan cepat memahami materi.', '2026-11-11 20:32:47', '2026-11-11 20:32:47');

-- ---------------------------------------------------------------------
-- Tabel: laporan_mengajar
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `laporan_mengajar`;
CREATE TABLE `laporan_mengajar` (
  `id_laporan` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `id_instruktur` int DEFAULT NULL,
  `tanggal_mengajar` date NOT NULL,
  `rincian_pelaksanaan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_laporan`),
  KEY `laporan_mengajar_id_pelatihan_index` (`id_pelatihan`),
  KEY `laporan_mengajar_id_instruktur_index` (`id_instruktur`),
  CONSTRAINT `laporan_mengajar_id_instruktur_foreign` FOREIGN KEY (`id_instruktur`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `laporan_mengajar_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel: pembiayaan
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `pembiayaan`;
CREATE TABLE `pembiayaan` (
  `id_pembiayaan` int NOT NULL AUTO_INCREMENT,
  `id_pelatihan` int NOT NULL,
  `id_uk` int DEFAULT NULL,
  `uraian` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `satuan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_satuan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_biaya` decimal(15,2) NOT NULL DEFAULT '0.00',
  `sumber_dana` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'diajukan',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_pembiayaan`),
  KEY `pembiayaan_id_pelatihan_index` (`id_pelatihan`),
  KEY `pembiayaan_id_uk_index` (`id_uk`),
  CONSTRAINT `pembiayaan_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE,
  CONSTRAINT `pembiayaan_id_uk_foreign` FOREIGN KEY (`id_uk`) REFERENCES `unit_kompetensi` (`id_uk`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pembiayaan` (`id_pembiayaan`, `id_pelatihan`, `id_uk`, `uraian`, `kategori`, `jumlah`, `satuan`, `harga_satuan`, `total_biaya`, `sumber_dana`, `status`, `keterangan`, `created_at`, `updated_at`) VALUES ('1', '1', '1', 'Honor Instruktur', 'honor', '1', 'orang', '1500000.00', '1500000.00', 'APBD', 'disetujui', 'Honor instruktur utama pelatihan.', '2026-11-16 03:04:36', '2026-11-16 03:04:36');

SET FOREIGN_KEY_CHECKS = 1;
