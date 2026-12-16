<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel users mengikuti skema db_manajemen_pelatihan:
     * id_user, nama_lengkap, username, password, role, status_aktif.
     * Kolom email, sub_role, kejuruan_id, nip, telepon adalah ekstensi
     * agar autentikasi dan fitur aplikasi tetap berjalan.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id_user', true);
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->enum('role', [
                'Super Admin',
                'Manajemen',
                'Ketua Kejuruan',
                'Penanggung Jawab',
                'Instruktur',
            ])->default('Instruktur');
            $table->boolean('status_aktif')->default(true);

            // Ekstensi aplikasi
            $table->string('email')->nullable()->unique();
            $table->string('sub_role', 30)->nullable();
            $table->integer('kejuruan_id')->nullable()->index();
            $table->string('nip', 50)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
