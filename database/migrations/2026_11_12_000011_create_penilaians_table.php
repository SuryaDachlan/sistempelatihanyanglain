<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian', function (Blueprint $table) {
            $table->integer('id_nilai', true);
            $table->integer('id_pelatihan');
            $table->string('nama_peserta', 100);
            $table->decimal('nilai_akhir', 5, 2)->default(0);

            // Ekstensi aplikasi: nilai rinci per materi & peserta
            $table->integer('id_siswa')->nullable()->index();
            $table->integer('id_kurikulum')->nullable()->index();
            $table->integer('id_instruktur')->nullable()->index();
            $table->decimal('nilai_teori', 5, 2)->default(0);
            $table->decimal('nilai_praktek', 5, 2)->default(0);
            $table->decimal('nilai_sikap', 5, 2)->default(0);
            $table->string('predikat', 30)->nullable(); // Kompeten, Belum Kompeten
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'id_kurikulum']);
            $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
            $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
            $table->foreign('id_kurikulum')->references('id_kurikulum')->on('kurikulum')->cascadeOnDelete();
            $table->foreign('id_instruktur')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian');
    }
};
