<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel-tabel yang ada di db_manajemen_pelatihan tetapi belum dipakai
     * secara langsung oleh UI aplikasi. Dibuat agar skema database lengkap
     * dan siap dipakai untuk pengembangan fitur berikutnya.
     */
    public function up(): void
    {
        if (!Schema::hasTable('elemen_kompetensi')) {
            Schema::create('elemen_kompetensi', function (Blueprint $table) {
                $table->integer('id_elemen', true);
                $table->integer('id_uk')->index();
                $table->string('nama_elemen');
                $table->integer('urutan')->default(0);

                $table->foreign('id_uk')->references('id_uk')->on('unit_kompetensi')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('kriteria_kerja')) {
            Schema::create('kriteria_kerja', function (Blueprint $table) {
                $table->integer('id_kriteria', true);
                $table->integer('id_elemen')->index();
                $table->text('deskripsi');
                $table->integer('urutan')->default(0);

                $table->foreign('id_elemen')->references('id_elemen')->on('elemen_kompetensi')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('laporan_mengajar')) {
            Schema::create('laporan_mengajar', function (Blueprint $table) {
                $table->integer('id_laporan', true);
                $table->integer('id_pelatihan')->index();
                $table->integer('id_instruktur')->nullable()->index();
                $table->date('tanggal_mengajar');
                $table->text('rincian_pelaksanaan');

                $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
                $table->foreign('id_instruktur')->references('id_user')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('matriks_jadwal')) {
            Schema::create('matriks_jadwal', function (Blueprint $table) {
                $table->integer('id_matriks', true);
                $table->integer('id_pelatihan')->index();
                $table->integer('id_instruktur')->index();
                $table->integer('id_uk')->index();
                $table->date('tanggal');
                $table->integer('jam_realisasi')->default(0);
                $table->string('keterangan')->nullable();

                $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
                $table->foreign('id_instruktur')->references('id_user')->on('users')->cascadeOnDelete();
                $table->foreign('id_uk')->references('id_uk')->on('unit_kompetensi')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('target_jam_pelatihan')) {
            Schema::create('target_jam_pelatihan', function (Blueprint $table) {
                $table->integer('id_target', true);
                $table->integer('id_pelatihan')->index();
                $table->integer('id_instruktur')->index();
                $table->integer('id_uk')->index();
                $table->tinyInteger('bulan');
                $table->year('tahun');
                $table->integer('jam_target')->default(0);

                $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
                $table->foreign('id_instruktur')->references('id_user')->on('users')->cascadeOnDelete();
                $table->foreign('id_uk')->references('id_uk')->on('unit_kompetensi')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('target_jam_pelatihan');
        Schema::dropIfExists('matriks_jadwal');
        Schema::dropIfExists('laporan_mengajar');
        Schema::dropIfExists('kriteria_kerja');
        Schema::dropIfExists('elemen_kompetensi');
    }
};
