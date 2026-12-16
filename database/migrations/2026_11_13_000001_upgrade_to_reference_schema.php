<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mengubah skema lama (kejuruans, skknis, pelatihans, ...) menjadi
     * skema db_manajemen_pelatihan (kejuruan, skkni, pelatihan, ...)
     * tanpa menghilangkan data yang sudah ada.
     *
     * Migrasi ini otomatis dilewati pada instalasi baru karena tabel lama
     * tidak ditemukan.
     */
    public function up(): void
    {
        if (!Schema::hasTable('kejuruans')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->dropNewTables();
        $this->createNewTables();
        $this->copyData();
        $this->dropOldTables();
        $this->renameNewTables();
        $this->addForeignKeys();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        // Transformasi skema tidak dibuat reversibel secara otomatis.
        // Gunakan file SQL cadangan di database/sql/ jika perlu rollback.
    }

    private function dropNewTables(): void
    {
        foreach ([
            'users_new', 'kejuruan_new', 'skkni_new', 'unit_kompetensi_new',
            'pelatihan_new', 'pelatihan_tim_new', 'kurikulum_new',
            'jadwal_pelatihan_new', 'penggunaan_bahan_new', 'siswa_new',
            'penilaian_new',
        ] as $table) {
            DB::statement("DROP TABLE IF EXISTS `{$table}`");
        }
    }

    private function createNewTables(): void
    {
        DB::statement("
            CREATE TABLE `users_new` (
                `id_user` INT NOT NULL AUTO_INCREMENT,
                `nama_lengkap` VARCHAR(100) NOT NULL,
                `username` VARCHAR(50) NOT NULL,
                `password` VARCHAR(255) NOT NULL,
                `role` ENUM('Super Admin','Manajemen','Ketua Kejuruan','Penanggung Jawab','Instruktur') NOT NULL DEFAULT 'Instruktur',
                `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `email` VARCHAR(255) NULL,
                `sub_role` VARCHAR(30) NULL,
                `kejuruan_id` INT NULL,
                `nip` VARCHAR(50) NULL,
                `telepon` VARCHAR(30) NULL,
                `email_verified_at` TIMESTAMP NULL,
                `remember_token` VARCHAR(100) NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_user`),
                UNIQUE KEY `users_username_unique` (`username`),
                UNIQUE KEY `users_email_unique` (`email`),
                KEY `users_kejuruan_id_index` (`kejuruan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `kejuruan_new` (
                `id_kejuruan` INT NOT NULL AUTO_INCREMENT,
                `nama_kejuruan` VARCHAR(100) NOT NULL,
                `id_ketua_kejuruan` INT NULL,
                `kode_kejuruan` VARCHAR(30) NULL,
                `deskripsi` TEXT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_kejuruan`),
                UNIQUE KEY `kejuruan_kode_kejuruan_unique` (`kode_kejuruan`),
                KEY `kejuruan_id_ketua_kejuruan_index` (`id_ketua_kejuruan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `skkni_new` (
                `id_skkni` INT NOT NULL AUTO_INCREMENT,
                `nomor_skkni` VARCHAR(50) NOT NULL,
                `tahun` YEAR NOT NULL,
                `tentang` TEXT NOT NULL,
                `masih_berlaku` ENUM('Berlaku','Tidak Berlaku') NOT NULL DEFAULT 'Berlaku',
                `id_kejuruan` INT NULL,
                `deskripsi` TEXT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
                `created_by` INT NULL,
                `approved_by` INT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_skkni`),
                KEY `skkni_id_kejuruan_index` (`id_kejuruan`),
                KEY `skkni_created_by_index` (`created_by`),
                KEY `skkni_approved_by_index` (`approved_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `unit_kompetensi_new` (
                `id_uk` INT NOT NULL AUTO_INCREMENT,
                `id_skkni` INT NULL,
                `nama_uk` VARCHAR(255) NOT NULL,
                `jenis_kompetensi` ENUM('Unit Kompetensi','Non Unit Kompetensi') NOT NULL DEFAULT 'Unit Kompetensi',
                `kode_unit` VARCHAR(50) NULL,
                `jenis_standar` VARCHAR(50) NULL,
                `deskripsi` TEXT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_uk`),
                KEY `unit_kompetensi_id_skkni_index` (`id_skkni`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `pelatihan_new` (
                `id_pelatihan` INT NOT NULL AUTO_INCREMENT,
                `nama_pelatihan` VARCHAR(150) NOT NULL,
                `id_kejuruan` INT NOT NULL,
                `id_penanggung_jawab` INT NULL,
                `id_kepala_upt` INT NULL,
                `id_kasi_ps` INT NULL,
                `id_skkni` INT NULL,
                `kode_pelatihan` VARCHAR(50) NULL,
                `deskripsi` TEXT NULL,
                `tanggal_mulai` DATE NULL,
                `tanggal_selesai` DATE NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
                `created_by` INT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_pelatihan`),
                UNIQUE KEY `pelatihan_kode_pelatihan_unique` (`kode_pelatihan`),
                KEY `pelatihan_id_kejuruan_index` (`id_kejuruan`),
                KEY `pelatihan_id_penanggung_jawab_index` (`id_penanggung_jawab`),
                KEY `pelatihan_id_skkni_index` (`id_skkni`),
                KEY `pelatihan_created_by_index` (`created_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `pelatihan_tim_new` (
                `id_tim` INT NOT NULL AUTO_INCREMENT,
                `id_pelatihan` INT NOT NULL,
                `id_user` INT NOT NULL,
                `peran` VARCHAR(100) NOT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_tim`),
                UNIQUE KEY `pelatihan_tim_id_pelatihan_id_user_unique` (`id_pelatihan`, `id_user`),
                KEY `pelatihan_tim_id_user_index` (`id_user`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `kurikulum_new` (
                `id_kurikulum` INT NOT NULL AUTO_INCREMENT,
                `id_pelatihan` INT NOT NULL,
                `id_uk` INT NULL,
                `uraian_materi` TEXT NOT NULL,
                `kode_materi` VARCHAR(50) NULL,
                `nama_materi` VARCHAR(255) NULL,
                `teori_jam` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `praktek_jam` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `total_jam` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `created_by` INT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_kurikulum`),
                KEY `kurikulum_id_pelatihan_index` (`id_pelatihan`),
                KEY `kurikulum_id_uk_index` (`id_uk`),
                KEY `kurikulum_created_by_index` (`created_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `jadwal_pelatihan_new` (
                `id_jadwal` INT NOT NULL AUTO_INCREMENT,
                `id_pelatihan` INT NOT NULL,
                `sesi_jp` INT NOT NULL DEFAULT 0,
                `waktu_mulai` TIME NOT NULL,
                `waktu_selesai` TIME NOT NULL,
                `tanggal` DATE NULL,
                `ruangan` VARCHAR(255) NULL,
                `topik` VARCHAR(255) NULL,
                `metode` VARCHAR(100) NULL,
                `id_kurikulum` INT NULL,
                `id_instruktur` INT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_jadwal`),
                KEY `jadwal_pelatihan_id_pelatihan_index` (`id_pelatihan`),
                KEY `jadwal_pelatihan_id_kurikulum_index` (`id_kurikulum`),
                KEY `jadwal_pelatihan_id_instruktur_index` (`id_instruktur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `penggunaan_bahan_new` (
                `id_bahan` INT NOT NULL AUTO_INCREMENT,
                `id_pelatihan` INT NOT NULL,
                `id_uk` INT NULL,
                `nama_bahan_baku` VARCHAR(100) NOT NULL,
                `jumlah_pakai` INT NOT NULL DEFAULT 1,
                `kategori` VARCHAR(30) NULL,
                `satuan` VARCHAR(50) NULL,
                `spesifikasi` TEXT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'diajukan',
                `keterangan` TEXT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_bahan`),
                KEY `penggunaan_bahan_id_pelatihan_index` (`id_pelatihan`),
                KEY `penggunaan_bahan_id_uk_index` (`id_uk`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `siswa_new` (
                `id_siswa` INT NOT NULL AUTO_INCREMENT,
                `id_pelatihan` INT NOT NULL,
                `nomor_induk` VARCHAR(50) NOT NULL,
                `nama` VARCHAR(255) NOT NULL,
                `email` VARCHAR(255) NULL,
                `telepon` VARCHAR(30) NULL,
                `instansi_asal` VARCHAR(255) NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_siswa`),
                UNIQUE KEY `siswa_nomor_induk_unique` (`nomor_induk`),
                KEY `siswa_id_pelatihan_index` (`id_pelatihan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE `penilaian_new` (
                `id_nilai` INT NOT NULL AUTO_INCREMENT,
                `id_pelatihan` INT NOT NULL,
                `nama_peserta` VARCHAR(100) NOT NULL,
                `nilai_akhir` DECIMAL(5,2) NOT NULL DEFAULT 0,
                `id_siswa` INT NULL,
                `id_kurikulum` INT NULL,
                `id_instruktur` INT NULL,
                `nilai_teori` DECIMAL(5,2) NOT NULL DEFAULT 0,
                `nilai_praktek` DECIMAL(5,2) NOT NULL DEFAULT 0,
                `nilai_sikap` DECIMAL(5,2) NOT NULL DEFAULT 0,
                `predikat` VARCHAR(30) NULL,
                `catatan` TEXT NULL,
                `created_at` TIMESTAMP NULL,
                `updated_at` TIMESTAMP NULL,
                PRIMARY KEY (`id_nilai`),
                UNIQUE KEY `penilaian_id_siswa_id_kurikulum_unique` (`id_siswa`, `id_kurikulum`),
                KEY `penilaian_id_pelatihan_index` (`id_pelatihan`),
                KEY `penilaian_id_kurikulum_index` (`id_kurikulum`),
                KEY `penilaian_id_instruktur_index` (`id_instruktur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function copyData(): void
    {
        DB::statement("
            INSERT INTO `users_new`
                (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`,
                 `email`, `sub_role`, `kejuruan_id`, `nip`, `telepon`,
                 `email_verified_at`, `remember_token`, `created_at`, `updated_at`)
            SELECT
                `id`,
                `name`,
                COALESCE(NULLIF(`email`, ''), CONCAT('user', `id`)),
                `password`,
                CASE
                    WHEN `role` = 'superadmin' THEN 'Super Admin'
                    WHEN `role` = 'manajemen' THEN 'Manajemen'
                    WHEN `role` = 'instruktur' AND `sub_role` = 'ketua_kejuruan' THEN 'Ketua Kejuruan'
                    WHEN `role` = 'instruktur' AND `sub_role` = 'penanggung_jawab' THEN 'Penanggung Jawab'
                    ELSE 'Instruktur'
                END,
                `is_active`,
                `email`,
                `sub_role`,
                `kejuruan_id`,
                `nip`,
                `telepon`,
                `email_verified_at`,
                `remember_token`,
                `created_at`,
                `updated_at`
            FROM `users`
        ");

        DB::statement("
            INSERT INTO `kejuruan_new`
                (`id_kejuruan`, `nama_kejuruan`, `id_ketua_kejuruan`, `kode_kejuruan`,
                 `deskripsi`, `created_at`, `updated_at`)
            SELECT `id`, `nama_kejuruan`, `ketua_id`, `kode_kejuruan`,
                   `deskripsi`, `created_at`, `updated_at`
            FROM `kejuruans`
        ");

        DB::statement("
            INSERT INTO `skkni_new`
                (`id_skkni`, `nomor_skkni`, `tahun`, `tentang`, `masih_berlaku`,
                 `id_kejuruan`, `deskripsi`, `status`, `created_by`, `approved_by`,
                 `created_at`, `updated_at`)
            SELECT `id`, `nomor_skkni`, `tahun`, `judul`,
                   CASE WHEN `status` = 'disetujui' THEN 'Berlaku' ELSE 'Tidak Berlaku' END,
                   `kejuruan_id`, `deskripsi`, `status`, `created_by`, `approved_by`,
                   `created_at`, `updated_at`
            FROM `skknis`
        ");

        DB::statement("
            INSERT INTO `unit_kompetensi_new`
                (`id_uk`, `id_skkni`, `nama_uk`, `jenis_kompetensi`, `kode_unit`,
                 `jenis_standar`, `deskripsi`, `created_at`, `updated_at`)
            SELECT `id`, `skkni_id`, `judul_unit`,
                   CASE
                       WHEN `jenis_standar` IN ('SKKNI', 'Inti', 'Unit Kompetensi') THEN 'Unit Kompetensi'
                       ELSE 'Non Unit Kompetensi'
                   END,
                   `kode_unit`, `jenis_standar`, `deskripsi`, `created_at`, `updated_at`
            FROM `unit_kompetensis`
        ");

        DB::statement("
            INSERT INTO `pelatihan_new`
                (`id_pelatihan`, `nama_pelatihan`, `id_kejuruan`, `id_penanggung_jawab`,
                 `id_skkni`, `kode_pelatihan`, `deskripsi`, `tanggal_mulai`,
                 `tanggal_selesai`, `status`, `created_by`, `created_at`, `updated_at`)
            SELECT `id`, `nama_pelatihan`, `kejuruan_id`, `penanggung_jawab_id`,
                   `skkni_id`, `kode_pelatihan`, `deskripsi`, `tanggal_mulai`,
                   `tanggal_selesai`, `status`, `created_by`, `created_at`, `updated_at`
            FROM `pelatihans`
        ");

        DB::statement("
            INSERT INTO `pelatihan_tim_new`
                (`id_tim`, `id_pelatihan`, `id_user`, `peran`, `created_at`, `updated_at`)
            SELECT `id`, `pelatihan_id`, `user_id`, `peran`, `created_at`, `updated_at`
            FROM `pelatihan_tims`
        ");

        DB::statement("
            INSERT INTO `kurikulum_new`
                (`id_kurikulum`, `id_pelatihan`, `id_uk`, `uraian_materi`, `kode_materi`,
                 `nama_materi`, `teori_jam`, `praktek_jam`, `total_jam`, `created_by`,
                 `created_at`, `updated_at`)
            SELECT `id`, `pelatihan_id`, `unit_kompetensi_id`, COALESCE(`pokok_bahasan`, ''),
                   `kode_materi`, `nama_materi`, `teori_jam`, `praktek_jam`, `total_jam`,
                   `created_by`, `created_at`, `updated_at`
            FROM `kurikulums`
        ");

        DB::statement("
            INSERT INTO `jadwal_pelatihan_new`
                (`id_jadwal`, `id_pelatihan`, `sesi_jp`, `waktu_mulai`, `waktu_selesai`,
                 `tanggal`, `ruangan`, `topik`, `metode`, `id_kurikulum`, `id_instruktur`,
                 `created_at`, `updated_at`)
            SELECT `id`, `pelatihan_id`,
                   GREATEST(TIMESTAMPDIFF(HOUR, `jam_mulai`, `jam_selesai`), 0),
                   `jam_mulai`, `jam_selesai`, `tanggal`, `ruangan`, `topik`, `metode`,
                   `kurikulum_id`, `instruktur_id`, `created_at`, `updated_at`
            FROM `jadwal_pelajarans`
        ");

        DB::statement("
            INSERT INTO `penggunaan_bahan_new`
                (`id_bahan`, `id_pelatihan`, `id_uk`, `nama_bahan_baku`, `jumlah_pakai`,
                 `kategori`, `satuan`, `spesifikasi`, `status`, `keterangan`,
                 `created_at`, `updated_at`)
            SELECT `id`, `pelatihan_id`, NULL, `nama_barang`, `jumlah`,
                   `kategori`, `satuan`, `spesifikasi`, `status`, `keterangan`,
                   `created_at`, `updated_at`
            FROM `barang_pelatihans`
        ");

        DB::statement("
            INSERT INTO `siswa_new`
                (`id_siswa`, `id_pelatihan`, `nomor_induk`, `nama`, `email`, `telepon`,
                 `instansi_asal`, `created_at`, `updated_at`)
            SELECT `id`, `pelatihan_id`, `nomor_induk`, `nama`, `email`, `telepon`,
                   `instansi_asal`, `created_at`, `updated_at`
            FROM `siswas`
        ");

        DB::statement("
            INSERT INTO `penilaian_new`
                (`id_nilai`, `id_pelatihan`, `nama_peserta`, `nilai_akhir`, `id_siswa`,
                 `id_kurikulum`, `id_instruktur`, `nilai_teori`, `nilai_praktek`,
                 `nilai_sikap`, `predikat`, `catatan`, `created_at`, `updated_at`)
            SELECT p.`id`,
                   COALESCE(s.`pelatihan_id`, (SELECT MIN(`id_pelatihan`) FROM `pelatihan_new`)),
                   COALESCE(s.`nama`, 'Peserta'),
                   p.`nilai_akhir`, p.`siswa_id`, p.`kurikulum_id`, p.`instruktur_id`,
                   p.`nilai_teori`, p.`nilai_praktek`, p.`nilai_sikap`, p.`predikat`,
                   p.`catatan`, p.`created_at`, p.`updated_at`
            FROM `penilaians` p
            LEFT JOIN `siswas` s ON s.`id` = p.`siswa_id`
        ");
    }

    private function dropOldTables(): void
    {
        foreach ([
            'penilaians', 'siswas', 'barang_pelatihans', 'jadwal_pelajarans',
            'kurikulums', 'pelatihan_tims', 'pelatihans', 'unit_kompetensis',
            'skknis', 'kejuruans', 'users',
        ] as $table) {
            DB::statement("DROP TABLE IF EXISTS `{$table}`");
        }
    }

    private function renameNewTables(): void
    {
        DB::statement("
            RENAME TABLE
                `users_new` TO `users`,
                `kejuruan_new` TO `kejuruan`,
                `skkni_new` TO `skkni`,
                `unit_kompetensi_new` TO `unit_kompetensi`,
                `pelatihan_new` TO `pelatihan`,
                `pelatihan_tim_new` TO `pelatihan_tim`,
                `kurikulum_new` TO `kurikulum`,
                `jadwal_pelatihan_new` TO `jadwal_pelatihan`,
                `penggunaan_bahan_new` TO `penggunaan_bahan`,
                `siswa_new` TO `siswa`,
                `penilaian_new` TO `penilaian`
        ");
    }

    private function addForeignKeys(): void
    {
        DB::statement('ALTER TABLE `users` ADD CONSTRAINT `users_kejuruan_id_foreign` FOREIGN KEY (`kejuruan_id`) REFERENCES `kejuruan` (`id_kejuruan`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `kejuruan` ADD CONSTRAINT `kejuruan_id_ketua_kejuruan_foreign` FOREIGN KEY (`id_ketua_kejuruan`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `skkni` ADD CONSTRAINT `skkni_id_kejuruan_foreign` FOREIGN KEY (`id_kejuruan`) REFERENCES `kejuruan` (`id_kejuruan`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `skkni` ADD CONSTRAINT `skkni_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `skkni` ADD CONSTRAINT `skkni_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `unit_kompetensi` ADD CONSTRAINT `unit_kompetensi_id_skkni_foreign` FOREIGN KEY (`id_skkni`) REFERENCES `skkni` (`id_skkni`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `pelatihan` ADD CONSTRAINT `pelatihan_id_kejuruan_foreign` FOREIGN KEY (`id_kejuruan`) REFERENCES `kejuruan` (`id_kejuruan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `pelatihan` ADD CONSTRAINT `pelatihan_id_skkni_foreign` FOREIGN KEY (`id_skkni`) REFERENCES `skkni` (`id_skkni`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `pelatihan` ADD CONSTRAINT `pelatihan_id_penanggung_jawab_foreign` FOREIGN KEY (`id_penanggung_jawab`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `pelatihan` ADD CONSTRAINT `pelatihan_id_kepala_upt_foreign` FOREIGN KEY (`id_kepala_upt`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `pelatihan` ADD CONSTRAINT `pelatihan_id_kasi_ps_foreign` FOREIGN KEY (`id_kasi_ps`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `pelatihan` ADD CONSTRAINT `pelatihan_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `pelatihan_tim` ADD CONSTRAINT `pelatihan_tim_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `pelatihan_tim` ADD CONSTRAINT `pelatihan_tim_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `kurikulum` ADD CONSTRAINT `kurikulum_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `kurikulum` ADD CONSTRAINT `kurikulum_id_uk_foreign` FOREIGN KEY (`id_uk`) REFERENCES `unit_kompetensi` (`id_uk`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `kurikulum` ADD CONSTRAINT `kurikulum_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `jadwal_pelatihan` ADD CONSTRAINT `jadwal_pelatihan_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `jadwal_pelatihan` ADD CONSTRAINT `jadwal_pelatihan_id_kurikulum_foreign` FOREIGN KEY (`id_kurikulum`) REFERENCES `kurikulum` (`id_kurikulum`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `jadwal_pelatihan` ADD CONSTRAINT `jadwal_pelatihan_id_instruktur_foreign` FOREIGN KEY (`id_instruktur`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `penggunaan_bahan` ADD CONSTRAINT `penggunaan_bahan_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `penggunaan_bahan` ADD CONSTRAINT `penggunaan_bahan_id_uk_foreign` FOREIGN KEY (`id_uk`) REFERENCES `unit_kompetensi` (`id_uk`) ON DELETE SET NULL');
        DB::statement('ALTER TABLE `siswa` ADD CONSTRAINT `siswa_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `penilaian` ADD CONSTRAINT `penilaian_id_pelatihan_foreign` FOREIGN KEY (`id_pelatihan`) REFERENCES `pelatihan` (`id_pelatihan`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `penilaian` ADD CONSTRAINT `penilaian_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `penilaian` ADD CONSTRAINT `penilaian_id_kurikulum_foreign` FOREIGN KEY (`id_kurikulum`) REFERENCES `kurikulum` (`id_kurikulum`) ON DELETE CASCADE');
        DB::statement('ALTER TABLE `penilaian` ADD CONSTRAINT `penilaian_id_instruktur_foreign` FOREIGN KEY (`id_instruktur`) REFERENCES `users` (`id_user`) ON DELETE SET NULL');
    }
};
