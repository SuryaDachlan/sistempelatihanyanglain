<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wewenang ditentukan sepenuhnya oleh role utama, sehingga kolom
     * sub_role tidak dipakai lagi. Akun demo Kepala PT juga disebut
     * Kepala KASI sesuai penamaan yang berlaku.
     */
    public function up(): void
    {
        $kasiAccountExists = DB::table('users')
            ->where('email', 'kepalakasi@simpel.test')
            ->orWhere('username', 'kepalakasi')
            ->exists();

        if (! $kasiAccountExists) {
            DB::table('users')
                ->where('email', 'kepalapt@simpel.test')
                ->update([
                    'email' => 'kepalakasi@simpel.test',
                    'username' => 'kepalakasi',
                ]);
        }

        if (Schema::hasColumn('users', 'sub_role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('sub_role');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'sub_role')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('sub_role', 30)->nullable()->after('role');
            });
        }

        DB::table('users')
            ->where('email', 'kepalakasi@simpel.test')
            ->update([
                'email' => 'kepalapt@simpel.test',
                'username' => 'kepalapt',
            ]);
    }
};
