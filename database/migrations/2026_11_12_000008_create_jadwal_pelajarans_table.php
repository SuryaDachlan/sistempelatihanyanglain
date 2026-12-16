<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pelatihan', function (Blueprint $table) {
            $table->integer('id_jadwal', true);
            $table->integer('id_pelatihan');
            $table->integer('sesi_jp')->default(0);
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');

            // Ekstensi aplikasi
            $table->date('tanggal')->nullable();
            $table->string('ruangan')->nullable();
            $table->string('topik')->nullable();
            $table->string('metode', 100)->nullable();
            $table->integer('id_kurikulum')->nullable()->index();
            $table->integer('id_instruktur')->nullable()->index();
            $table->timestamps();

            $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
            $table->foreign('id_kurikulum')->references('id_kurikulum')->on('kurikulum')->nullOnDelete();
            $table->foreign('id_instruktur')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pelatihan');
    }
};
