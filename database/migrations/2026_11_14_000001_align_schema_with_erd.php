<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyelaraskan skema dengan ERD terbaru:
     * - hapus tabel yang tidak lagi dipakai (pelatihan_tim, matriks_jadwal,
     *   target_jam_pelatihan),
     * - tambah tabel pembiayaan.
     *
     * Tabel framework (users, cache, jobs, sessions, migrations, dll.) tidak
     * disentuh karena dibutuhkan oleh Laravel.
     */
    public function up(): void
    {
        Schema::dropIfExists('pelatihan_tim');
        Schema::dropIfExists('matriks_jadwal');
        Schema::dropIfExists('target_jam_pelatihan');

        if (! Schema::hasTable('pembiayaan')) {
            Schema::create('pembiayaan', function (Blueprint $table) {
                $table->integer('id_pembiayaan', true);
                $table->integer('id_pelatihan')->index();
                $table->integer('id_uk')->nullable()->index();
                $table->string('uraian', 255);
                $table->string('kategori', 50)->nullable();
                $table->integer('jumlah')->default(1);
                $table->string('satuan', 50)->nullable();
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('total_biaya', 15, 2)->default(0);
                $table->string('sumber_dana', 100)->nullable();
                $table->string('status', 20)->default('diajukan'); // diajukan, disetujui, dicairkan
                $table->text('keterangan')->nullable();
                $table->timestamps();

                $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
                $table->foreign('id_uk')->references('id_uk')->on('unit_kompetensi')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembiayaan');

        if (! Schema::hasTable('pelatihan_tim')) {
            Schema::create('pelatihan_tim', function (Blueprint $table) {
                $table->integer('id_tim', true);
                $table->integer('id_pelatihan');
                $table->integer('id_user');
                $table->string('peran', 100);
                $table->timestamps();

                $table->unique(['id_pelatihan', 'id_user']);
                $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
                $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('matriks_jadwal')) {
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

        if (! Schema::hasTable('target_jam_pelatihan')) {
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
};
