<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar akses
    |--------------------------------------------------------------------------
    |
    | Satu sumber kebenaran untuk hak akses. Role utama selalu menang; bila
    | tidak mengizinkan, AccessResolver melihat penugasan aktif yang cocok
    | dengan konteks pelatihan/kejuruan.
    |
    */

    'session_key' => 'active_assignment_id',

    'roles' => [
        'Super Admin' => [
            'manage-users',
            'manage-kejuruan',
            'manage-skkni',
        ],
        'Ketua Kejuruan' => [],
        // Label lama bukan lagi sumber wewenang operasional; PJ/Tim hanya
        // bertindak melalui penugasan aktif pada pelatihan yang ditunjuk.
        'Penanggung Jawab' => [],
        'Instruktur' => [
            'grade-siswa',
            'kelola-jadwal',
        ],
        'Manajemen' => [],
    ],

    'assignments' => [
        'pj' => [
            'label' => 'Penanggung Jawab',
            'abilities' => [
                'edit-identitas-pelatihan',
                'kelola-penugasan',
                'kelola-pelatihan',
                'kelola-kurikulum',
                'kelola-jadwal',
                'kelola-barang',
                'kelola-siswa',
            ],
        ],
        'ketua_kejuruan' => [
            'label' => 'Ketua Kejuruan',
            'abilities' => [
                'create-pelatihan',
                'delete-pelatihan',
                'tunjuk-pj',
                'kelola-pelatihan',
                'kelola-kurikulum',
                'kelola-jadwal',
                'kelola-barang',
                'kelola-siswa',
            ],
        ],
        'tim' => [
            'label' => 'Tim',
            'abilities' => [
                'kelola-pelatihan',
                'kelola-kurikulum',
                'kelola-jadwal',
                'kelola-barang',
                'kelola-siswa',
                'grade-siswa',
            ],
        ],
    ],

    /*
    | Aksi yang memerlukan konteks pelatihan/kejuruan. Untuk role utama,
    | konteks lama tetap dipertahankan lewat Pelatihan::isManagedBy().
    */
    'contextual' => [
        'delete-pelatihan',
        'edit-identitas-pelatihan',
        'tunjuk-pj',
        'kelola-penugasan',
        'kelola-pelatihan',
        'kelola-kurikulum',
        'kelola-jadwal',
        'kelola-barang',
        'kelola-siswa',
        'grade-siswa',
    ],
];
