<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel pendukung aplikasi: data detail peserta pelatihan.
     */
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->integer('id_siswa', true);
            $table->integer('id_pelatihan');
            $table->string('nomor_induk', 50)->unique();
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('instansi_asal')->nullable();
            $table->timestamps();

            $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};
