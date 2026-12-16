<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penugasan sub role: satu user dapat memiliki beberapa penugasan,
     * tetapi hanya satu penugasan aktif yang dipilih sebagai mode.
     */
    public function up(): void
    {
        Schema::create('penugasan', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('user_id');
            $table->enum('sub_role', ['pj', 'ketua_kejuruan', 'tim']);
            $table->integer('pelatihan_id')->nullable();
            $table->integer('kejuruan_id')->nullable();
            $table->integer('ditunjuk_oleh');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->unique(
                ['user_id', 'sub_role', 'pelatihan_id', 'kejuruan_id', 'status'],
                'penugasan_user_role_context_status_unique'
            );

            $table->foreign('user_id')->references('id_user')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('pelatihan_id')->references('id_pelatihan')->on('pelatihan')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('kejuruan_id')->references('id_kejuruan')->on('kejuruan')
                ->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('ditunjuk_oleh')->references('id_user')->on('users')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan');
    }
};
