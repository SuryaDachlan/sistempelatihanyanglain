<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Samakan data lama dengan pilihan metode sesi yang sekarang hanya
     * Hard Skill dan Soft Skill.
     */
    public function up(): void
    {
        if (! Schema::hasTable('jadwal_pelatihan') || ! Schema::hasColumn('jadwal_pelatihan', 'metode')) {
            return;
        }

        DB::table('jadwal_pelatihan')
            ->whereRaw("LOWER(TRIM(COALESCE(metode, ''))) = 'soft skill'")
            ->update(['metode' => 'Soft Skill']);

        // Nilai lama seperti Teori/Praktik/Ujian diperlakukan sebagai Hard Skill,
        // sama dengan aturan JadwalSlotService::isSoftSkill().
        DB::table('jadwal_pelatihan')
            ->where(function ($query): void {
                $query->whereNull('metode')
                    ->orWhere('metode', '')
                    ->orWhereRaw("LOWER(TRIM(metode)) <> 'soft skill'");
            })
            ->update(['metode' => 'Hard Skill']);
    }

    /**
     * Normalisasi data tidak dapat dibalik.
     */
    public function down(): void
    {
        //
    }
};
