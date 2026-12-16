<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skkni', function (Blueprint $table) {
            $table->integer('id_skkni', true);
            $table->string('nomor_skkni', 50);
            $table->year('tahun');
            $table->text('tentang');
            $table->enum('masih_berlaku', ['Berlaku', 'Tidak Berlaku'])->default('Berlaku');

            // Ekstensi aplikasi (relasi kejuruan, alur persetujuan, dsb.)
            $table->integer('id_kejuruan')->nullable()->index();
            $table->text('deskripsi')->nullable();
            $table->string('status', 20)->default('draft'); // draft, disetujui, ditolak
            $table->integer('created_by')->nullable()->index();
            $table->integer('approved_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('id_kejuruan')->references('id_kejuruan')->on('kejuruan')->nullOnDelete();
            $table->foreign('created_by')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skkni');
    }
};
