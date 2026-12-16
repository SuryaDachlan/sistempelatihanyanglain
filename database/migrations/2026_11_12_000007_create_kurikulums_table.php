<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kurikulum', function (Blueprint $table) {
            $table->integer('id_kurikulum', true);
            $table->integer('id_pelatihan');
            $table->integer('id_uk')->nullable()->index();
            $table->text('uraian_materi');

            // Ekstensi aplikasi
            $table->string('kode_materi', 50)->nullable();
            $table->string('nama_materi')->nullable();
            $table->unsignedSmallInteger('teori_jam')->default(0);
            $table->unsignedSmallInteger('praktek_jam')->default(0);
            $table->unsignedSmallInteger('total_jam')->default(0);
            $table->integer('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('id_pelatihan')->references('id_pelatihan')->on('pelatihan')->cascadeOnDelete();
            $table->foreign('id_uk')->references('id_uk')->on('unit_kompetensi')->nullOnDelete();
            $table->foreign('created_by')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kurikulum');
    }
};
