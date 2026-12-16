<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kurikulum', function (Blueprint $table) {
            if (! Schema::hasColumn('kurikulum', 'id_instruktur_2')) {
                $table->integer('id_instruktur_2')->nullable()->after('id_instruktur');
            }
            if (! Schema::hasColumn('kurikulum', 'nama_instruktur_2')) {
                $table->string('nama_instruktur_2', 255)->nullable()->after('nama_instruktur');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kurikulum', function (Blueprint $table) {
            foreach (['nama_instruktur_2', 'id_instruktur_2'] as $column) {
                if (Schema::hasColumn('kurikulum', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
