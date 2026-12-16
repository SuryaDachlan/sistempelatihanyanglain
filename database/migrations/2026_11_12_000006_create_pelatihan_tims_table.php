<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel pendukung aplikasi: susunan TIM per pelatihan.
     */
    public function up(): void
    {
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

    public function down(): void
    {
        Schema::dropIfExists('pelatihan_tim');
    }
};
