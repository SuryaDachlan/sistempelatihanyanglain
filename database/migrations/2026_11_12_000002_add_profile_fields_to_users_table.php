<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Kolom profil sudah dibuat langsung pada migrasi users
     * (nama_lengkap, role, sub_role, kejuruan_id, nip, telepon, status_aktif).
     * Migrasi ini dipertahankan agar riwayat migrasi database lama tetap valid.
     */
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
