<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pendaftaran')) {
            Schema::create('pendaftaran', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_pelatihan');
                $table->string('nama');
                $table->string('email')->nullable();
                $table->string('telepon', 50)->nullable();
                $table->string('instansi_asal')->nullable();
                $table->enum('status', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('presensi')) {
            Schema::create('presensi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_pelatihan');
                $table->unsignedBigInteger('id_jadwal');
                $table->unsignedBigInteger('id_siswa');
                $table->enum('status', ['Hadir', 'Izin', 'Sakit', 'Alpha'])->default('Hadir');
                $table->string('keterangan')->nullable();
                $table->unsignedBigInteger('dicatat_oleh')->nullable();
                $table->timestamps();
                $table->unique(['id_jadwal', 'id_siswa']);
            });
        }

        if (! Schema::hasTable('sertifikat')) {
            Schema::create('sertifikat', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_pelatihan');
                $table->unsignedBigInteger('id_siswa');
                $table->string('nomor_sertifikat', 100)->unique();
                $table->date('tanggal_terbit');
                $table->enum('status', ['terbit', 'dicabut'])->default('terbit');
                $table->timestamps();
                $table->unique(['id_pelatihan', 'id_siswa']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('pendaftaran');
    }
};
