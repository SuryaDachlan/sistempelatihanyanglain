<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penilaian_kuk')) {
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

        $pelatihanType = $resolveColumnSpec('pelatihan', 'id_pelatihan');
        $kurikulumType = $resolveColumnSpec('kurikulum', 'id_kurikulum');
        $siswaType = $resolveColumnSpec('siswa', 'id_siswa');
        $kriteriaType = $resolveColumnSpec('kriteria_kerja', 'id_kriteria');
        $userType = $resolveColumnSpec('users', 'id_user');

        Schema::create('penilaian_kuk', function (Blueprint $table) use (
            $pelatihanType,
            $kurikulumType,
            $siswaType,
            $kriteriaType,
            $userType
        ) {
            $table->bigIncrements('id');

            match ($pelatihanType) {
                'unsignedBigInteger' => $table->unsignedBigInteger('id_pelatihan'),
                'bigInteger' => $table->bigInteger('id_pelatihan'),
                'unsignedInteger' => $table->unsignedInteger('id_pelatihan'),
                default => $table->integer('id_pelatihan'),
            };

            match ($kurikulumType) {
                'unsignedBigInteger' => $table->unsignedBigInteger('id_kurikulum'),
                'bigInteger' => $table->bigInteger('id_kurikulum'),
                'unsignedInteger' => $table->unsignedInteger('id_kurikulum'),
                default => $table->integer('id_kurikulum'),
            };

            match ($siswaType) {
                'unsignedBigInteger' => $table->unsignedBigInteger('id_siswa'),
                'bigInteger' => $table->bigInteger('id_siswa'),
                'unsignedInteger' => $table->unsignedInteger('id_siswa'),
                default => $table->integer('id_siswa'),
            };

            match ($kriteriaType) {
                'unsignedBigInteger' => $table->unsignedBigInteger('id_kriteria'),
                'bigInteger' => $table->bigInteger('id_kriteria'),
                'unsignedInteger' => $table->unsignedInteger('id_kriteria'),
                default => $table->integer('id_kriteria'),
            };

            $table->string('percobaan_1', 5)->nullable();
            $table->string('percobaan_2', 5)->nullable();
            $table->string('percobaan_3', 5)->nullable();

            match ($userType) {
                'unsignedBigInteger' => $table->unsignedBigInteger('dinilai_oleh')->nullable(),
                'bigInteger' => $table->bigInteger('dinilai_oleh')->nullable(),
                'unsignedInteger' => $table->unsignedInteger('dinilai_oleh')->nullable(),
                default => $table->integer('dinilai_oleh')->nullable(),
            };

            $table->timestamps();

            $table->unique(['id_kurikulum', 'id_siswa', 'id_kriteria'], 'penilaian_kuk_kurikulum_siswa_kriteria_unique');

            if (Schema::hasTable('pelatihan')) {
                $table->foreign('id_pelatihan', 'penilaian_kuk_id_pelatihan_foreign')
                    ->references('id_pelatihan')
                    ->on('pelatihan')
                    ->cascadeOnDelete();
            }

            if (Schema::hasTable('kurikulum')) {
                $table->foreign('id_kurikulum', 'penilaian_kuk_id_kurikulum_foreign')
                    ->references('id_kurikulum')
                    ->on('kurikulum')
                    ->cascadeOnDelete();
            }

            if (Schema::hasTable('siswa')) {
                $table->foreign('id_siswa', 'penilaian_kuk_id_siswa_foreign')
                    ->references('id_siswa')
                    ->on('siswa')
                    ->cascadeOnDelete();
            }

            if (Schema::hasTable('kriteria_kerja')) {
                $table->foreign('id_kriteria', 'penilaian_kuk_id_kriteria_foreign')
                    ->references('id_kriteria')
                    ->on('kriteria_kerja')
                    ->cascadeOnDelete();
            }

            if (Schema::hasTable('users')) {
                $table->foreign('dinilai_oleh', 'penilaian_kuk_dinilai_oleh_foreign')
                    ->references('id_user')
                    ->on('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_kuk');
    }
};
