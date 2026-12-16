<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelatihan', function (Blueprint $table) {
            if (! Schema::hasColumn('pelatihan', 'kualifikasi_jenjang')) {
                $table->string('kualifikasi_jenjang', 150)->nullable()->default('-')->after('nama_pelatihan');
            }
            if (! Schema::hasColumn('pelatihan', 'tahap')) {
                $table->string('tahap', 100)->nullable()->after('kualifikasi_jenjang');
            }
            if (! Schema::hasColumn('pelatihan', 'jenis_pendanaan')) {
                $table->string('jenis_pendanaan', 50)->nullable()->after('tahap');
            }
            if (! Schema::hasColumn('pelatihan', 'tahun_anggaran')) {
                $table->string('tahun_anggaran', 20)->nullable()->after('jenis_pendanaan');
            }
        });

        Schema::table('kurikulum', function (Blueprint $table) {
            if (! Schema::hasColumn('kurikulum', 'kelompok')) {
                $table->string('kelompok', 30)->default('unit_kompetensi')->after('id_uk');
            }
            if (! Schema::hasColumn('kurikulum', 'id_instruktur')) {
                $table->integer('id_instruktur')->nullable()->after('kelompok');
            }
            if (! Schema::hasColumn('kurikulum', 'nama_instruktur')) {
                $table->string('nama_instruktur', 255)->nullable()->after('id_instruktur');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kurikulum', function (Blueprint $table) {
            foreach (['nama_instruktur', 'id_instruktur', 'kelompok'] as $column) {
                if (Schema::hasColumn('kurikulum', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('pelatihan', function (Blueprint $table) {
            foreach (['tahun_anggaran', 'jenis_pendanaan', 'tahap', 'kualifikasi_jenjang'] as $column) {
                if (Schema::hasColumn('pelatihan', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
