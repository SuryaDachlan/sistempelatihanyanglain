<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan kolom role pada users mendukung 'Peserta'
        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'Instruktur'");

        Schema::table('pendaftaran', function (Blueprint $table) {
            if (! Schema::hasColumn('pendaftaran', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
            }
            if (! Schema::hasColumn('pendaftaran', 'id_kejuruan')) {
                $table->unsignedBigInteger('id_kejuruan')->nullable()->after('id_pelatihan');
            }
            if (! Schema::hasColumn('pendaftaran', 'nik')) {
                $table->string('nik', 32)->nullable()->after('nama');
            }
            if (! Schema::hasColumn('pendaftaran', 'tempat_lahir')) {
                $table->string('tempat_lahir', 100)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('pendaftaran', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            }
            if (! Schema::hasColumn('pendaftaran', 'jenis_kelamin')) {
                $table->string('jenis_kelamin', 20)->nullable()->after('tanggal_lahir');
            }
            if (! Schema::hasColumn('pendaftaran', 'alamat')) {
                $table->text('alamat')->nullable()->after('jenis_kelamin');
            }
            if (! Schema::hasColumn('pendaftaran', 'pendidikan_terakhir')) {
                $table->string('pendidikan_terakhir', 50)->nullable()->after('instansi_asal');
            }
            if (! Schema::hasColumn('pendaftaran', 'foto_selfie')) {
                $table->string('foto_selfie')->nullable()->after('pendidikan_terakhir');
            }
        });

        DB::statement('ALTER TABLE pendaftaran MODIFY COLUMN id_pelatihan BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $cols = ['user_id', 'id_kejuruan', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'pendidikan_terakhir', 'foto_selfie'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('pendaftaran', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
