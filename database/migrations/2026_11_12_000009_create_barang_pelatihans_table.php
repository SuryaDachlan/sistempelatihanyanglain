<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan_bahan', function (Blueprint $table) {
            $table->integer('id_bahan', true);
            $table->integer('id_pelatihan');
            $table->integer('id_uk')->nullable()->index();
            $table->string('nama_bahan_baku', 100);
            $table->integer('jumlah_pakai')->default(1);

            // Ekstensi aplikasi
            $table->string('kategori', 30)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->string('status', 20)->default('diajukan'); // diajukan, disetujui, tersedia
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
            $table->foreign('id_uk')->references('id_uk')->on('unit_kompetensi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_bahan');
    }
};
