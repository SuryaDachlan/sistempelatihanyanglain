<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelatihan', function (Blueprint $table) {
            $table->integer('id_pelatihan', true);
            $table->string('nama_pelatihan', 150);
            $table->integer('id_kejuruan');
            $table->integer('id_penanggung_jawab')->nullable()->index();
            $table->integer('id_kepala_upt')->nullable()->index();
            $table->integer('id_kasi_ps')->nullable()->index();

            // Ekstensi aplikasi
            $table->integer('id_skkni')->nullable()->index();
            $table->string('kode_pelatihan', 50)->nullable()->unique();
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 20)->default('draft'); // draft, berjalan, selesai, dibatalkan
            $table->integer('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('id_kejuruan')->references('id_kejuruan')->on('kejuruan')->cascadeOnDelete();
            $table->foreign('id_skkni')->references('id_skkni')->on('skkni')->nullOnDelete();
            $table->foreign('id_penanggung_jawab')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('id_kepala_upt')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('id_kasi_ps')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('created_by')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelatihan');
    }
};
