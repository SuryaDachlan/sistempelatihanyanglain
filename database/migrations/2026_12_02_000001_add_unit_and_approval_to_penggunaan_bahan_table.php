<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penggunaan_bahan')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        $isMysqlFamily = in_array($driver, ['mysql', 'mariadb'], true);

        $resolveColumnSpec = function (string $tableName, string $columnName) use ($isMysqlFamily): string {
            if (! $isMysqlFamily || ! Schema::hasTable($tableName)) {
                return 'unsignedBigInteger';
            }

            $meta = DB::selectOne(
                'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                [$tableName, $columnName]
            );

            $type = strtolower((string) ($meta->COLUMN_TYPE ?? ''));

            if (str_contains($type, 'bigint') && str_contains($type, 'unsigned')) {
                return 'unsignedBigInteger';
            }

            if (str_contains($type, 'bigint')) {
                return 'bigInteger';
            }

            if (str_contains($type, 'int') && str_contains($type, 'unsigned')) {
                return 'unsignedInteger';
            }

            return 'integer';
        };

        if (! Schema::hasColumn('penggunaan_bahan', 'id_kurikulum')) {
            $kurikulumColType = $resolveColumnSpec('kurikulum', 'id_kurikulum');
            Schema::table('penggunaan_bahan', function (Blueprint $table) use ($kurikulumColType) {
                match ($kurikulumColType) {
                    'unsignedBigInteger' => $table->unsignedBigInteger('id_kurikulum')->nullable(),
                    'bigInteger' => $table->bigInteger('id_kurikulum')->nullable(),
                    'unsignedInteger' => $table->unsignedInteger('id_kurikulum')->nullable(),
                    default => $table->integer('id_kurikulum')->nullable(),
                };

                if (Schema::hasTable('kurikulum')) {
                    $table->foreign('id_kurikulum', 'penggunaan_bahan_id_kurikulum_foreign')
                        ->references('id_kurikulum')
                        ->on('kurikulum')
                        ->nullOnDelete();
                }
            });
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
            $userColType = $resolveColumnSpec('users', 'id_user');
            Schema::table('penggunaan_bahan', function (Blueprint $table) use ($userColType) {
                match ($userColType) {
                    'unsignedBigInteger' => $table->unsignedBigInteger('disetujui_oleh')->nullable(),
                    'bigInteger' => $table->bigInteger('disetujui_oleh')->nullable(),
                    'unsignedInteger' => $table->unsignedInteger('disetujui_oleh')->nullable(),
                    default => $table->integer('disetujui_oleh')->nullable(),
                };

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

    public function down(): void
    {
        if (! Schema::hasTable('penggunaan_bahan')) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys('penggunaan_bahan'))
            ->pluck('name')
            ->all();

        Schema::table('penggunaan_bahan', function (Blueprint $table) use ($foreignKeys) {
            if (in_array('penggunaan_bahan_id_kurikulum_foreign', $foreignKeys, true)) {
                $table->dropForeign('penggunaan_bahan_id_kurikulum_foreign');
            }
            if (in_array('penggunaan_bahan_disetujui_oleh_foreign', $foreignKeys, true)) {
                $table->dropForeign('penggunaan_bahan_disetujui_oleh_foreign');
            }
        });

        $columns = array_values(array_filter(
            ['id_kurikulum', 'status_persetujuan', 'catatan_persetujuan', 'disetujui_oleh', 'disetujui_at'],
            fn (string $column): bool => Schema::hasColumn('penggunaan_bahan', $column)
        ));

        if ($columns !== []) {
            Schema::table('penggunaan_bahan', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
