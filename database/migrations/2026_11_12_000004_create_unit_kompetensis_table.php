<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kompetensi', function (Blueprint $table) {
            $table->integer('id_uk', true);
            $table->integer('id_skkni')->nullable()->index();
            $table->string('nama_uk');
            $table->enum('jenis_kompetensi', ['Unit Kompetensi', 'Non Unit Kompetensi'])
                ->default('Unit Kompetensi');

            // Ekstensi aplikasi
            $table->string('kode_unit', 50)->nullable();
            $table->string('jenis_standar', 50)->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->foreign('id_skkni')->references('id_skkni')->on('skkni')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_kompetensi');
    }
};
