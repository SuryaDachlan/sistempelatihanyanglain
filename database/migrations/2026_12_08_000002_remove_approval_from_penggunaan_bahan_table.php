<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur persetujuan barang dihapus: pengelola pelatihan mencatat
     * kebutuhan barang tanpa alur approval Super Admin.
     */
    public function up(): void
    {
        if (! Schema::hasTable('penggunaan_bahan')) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys('penggunaan_bahan'))
            ->pluck('name')
            ->all();

        if (in_array('penggunaan_bahan_disetujui_oleh_foreign', $foreignKeys, true)) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) {
                $table->dropForeign('penggunaan_bahan_disetujui_oleh_foreign');
            });
        }

        $columns = array_values(array_filter(
            ['status_persetujuan', 'catatan_persetujuan', 'disetujui_oleh', 'disetujui_at'],
            fn (string $column): bool => Schema::hasColumn('penggunaan_bahan', $column)
        ));

        if ($columns !== []) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('penggunaan_bahan')) {
            return;
        }

        if (! Schema::hasColumn('penggunaan_bahan', 'status_persetujuan')) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) {
                $table->string('status_persetujuan', 30)->default('menunggu');
            });
        }

        if (! Schema::hasColumn('penggunaan_bahan', 'catatan_persetujuan')) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) {
                $table->text('catatan_persetujuan')->nullable();
            });
        }

        if (! Schema::hasColumn('penggunaan_bahan', 'disetujui_oleh')) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) {
                $table->integer('disetujui_oleh')->nullable();

                if (Schema::hasTable('users')) {
                    $table->foreign('disetujui_oleh', 'penggunaan_bahan_disetujui_oleh_foreign')
                        ->references('id_user')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasColumn('penggunaan_bahan', 'disetujui_at')) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) {
                $table->timestamp('disetujui_at')->nullable();
            });
        }
    }
};
