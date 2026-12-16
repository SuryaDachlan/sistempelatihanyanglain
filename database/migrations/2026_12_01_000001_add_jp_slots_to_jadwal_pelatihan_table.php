<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jadwal_pelatihan')) {
            return;
        }

        if (! Schema::hasColumn('jadwal_pelatihan', 'jp_mulai')) {
            Schema::table('jadwal_pelatihan', function (Blueprint $table) {
                $table->unsignedTinyInteger('jp_mulai')->nullable();
            });
        }

        if (! Schema::hasColumn('jadwal_pelatihan', 'jp_selesai')) {
            Schema::table('jadwal_pelatihan', function (Blueprint $table) {
                $table->unsignedTinyInteger('jp_selesai')->nullable();
            });
        }

        if (! Schema::hasColumn('jadwal_pelatihan', 'jumlah_jp')) {
            Schema::table('jadwal_pelatihan', function (Blueprint $table) {
                $table->unsignedTinyInteger('jumlah_jp')->nullable();
            });
        }

        if (! Schema::hasColumn('jadwal_pelatihan', 'durasi_menit')) {
            Schema::table('jadwal_pelatihan', function (Blueprint $table) {
                $table->unsignedSmallInteger('durasi_menit')->nullable();
            });
        }

        if (Schema::hasColumn('jadwal_pelatihan', 'metode')) {
            $driver = Schema::getConnection()->getDriverName();
            $needsStringMetode = false;

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $columnMeta = DB::selectOne(
                    'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    ['jadwal_pelatihan', 'metode']
                );

                if ($columnMeta !== null && str_starts_with(strtolower((string) $columnMeta->COLUMN_TYPE), 'enum(')) {
                    $needsStringMetode = true;
                }
            } elseif (str_contains(strtolower((string) Schema::getColumnType('jadwal_pelatihan', 'metode')), 'enum')) {
                $needsStringMetode = true;
            }

            if ($needsStringMetode) {
                Schema::table('jadwal_pelatihan', function (Blueprint $table) {
                    $table->string('metode', 50)->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('jadwal_pelatihan')) {
            return;
        }

        $columns = array_values(array_filter(
            ['jp_mulai', 'jp_selesai', 'jumlah_jp', 'durasi_menit'],
            fn (string $column): bool => Schema::hasColumn('jadwal_pelatihan', $column)
        ));

        if ($columns !== []) {
            Schema::table('jadwal_pelatihan', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
