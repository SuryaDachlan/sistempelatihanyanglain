<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kejuruan', function (Blueprint $table) {
            $table->integer('id_kejuruan', true);
            $table->string('nama_kejuruan', 100);
            $table->integer('id_ketua_kejuruan')->nullable()->index();

            // Ekstensi aplikasi
            $table->string('kode_kejuruan', 30)->nullable()->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        // users.kejuruan_id -> kejuruan.id_kejuruan
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('kejuruan_id')
                ->references('id_kejuruan')
                ->on('kejuruan')
                ->nullOnDelete();
        });

        Schema::table('kejuruan', function (Blueprint $table) {
            $table->foreign('id_ketua_kejuruan')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['kejuruan_id']);
        });

        Schema::table('kejuruan', function (Blueprint $table) {
            $table->dropForeign(['id_ketua_kejuruan']);
        });

        Schema::dropIfExists('kejuruan');
    }
};
