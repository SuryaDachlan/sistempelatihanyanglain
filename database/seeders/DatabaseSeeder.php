<?php

namespace Database\Seeders;

use App\Models\BarangPelatihan;
use App\Models\ElemenKompetensi;
use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\KriteriaKerja;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Pembiayaan;
use App\Models\Penilaian;
use App\Models\Penugasan;
use App\Models\Siswa;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $hashedPassword = Hash::make('password');

        $superadmin = User::updateOrCreate(
            ['email' => 'superadmin@simpel.test'],
            [
                'nama_lengkap' => 'Super Admin',
                'username' => 'Super Admin',
                'email' => 'superadmin@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Super Admin',
                'nip' => '198001012005011001',
                'telepon' => '081200000001',
                'status_aktif' => true,
            ]
        );

        $dewi = User::updateOrCreate(
            ['email' => 'dewi@simpel.test'],
            [
                'nama_lengkap' => 'DEWI HAFIYYA, A, Md.',
                'username' => 'Dewi',
                'email' => 'dewi@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Instruktur',
                'nip' => '198404042008042001',
                'telepon' => '081200000002',
                'status_aktif' => true,
            ]
        );

        $ongki = User::updateOrCreate(
            ['email' => 'ongki@simpel.test'],
            [
                'nama_lengkap' => 'ONGKI PERMONO AJI, S.T.,M.T.',
                'username' => 'Ongki',
                'email' => 'ongki@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Instruktur',
                'nip' => '19790115 200604 1 016',
                'telepon' => '081200000003',
                'status_aktif' => true,
            ]
        );

        $aryo = User::updateOrCreate(
            ['email' => 'aryo@simpel.test'],
            [
                'nama_lengkap' => 'Aryo Bagus Satrio Wicaksono',
                'username' => 'Aryo',
                'email' => 'aryo@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Manajemen',
                'nip' => '198706062011061003',
                'telepon' => '081200000004',
                'status_aktif' => true,
            ]
        );

        $satya = User::updateOrCreate(
            ['email' => 'satya@simpel.test'],
            [
                'nama_lengkap' => 'Muhammad Satya Al Farizy',
                'username' => 'Satya',
                'email' => 'satya@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Manajemen',
                'nip' => '198807072012071004',
                'telepon' => '081200000005',
                'status_aktif' => true,
            ]
        );

        $surya = User::updateOrCreate(
            ['email' => 'surya@simpel.test'],
            [
                'nama_lengkap' => 'Surya Dachlan Pratama',
                'username' => 'Surya',
                'email' => 'surya@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Manajemen',
                'nip' => '198908082013081005',
                'telepon' => '081200000006',
                'status_aktif' => true,
            ]
        );

        $isman = User::updateOrCreate(
            ['email' => 'isman@simpel.test'],
            [
                'nama_lengkap' => 'Isman Widodo, A.P., M.M.',
                'username' => 'Isman',
                'email' => 'isman@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Manajemen',
                'nip' => '19750125 199412 1 001',
                'telepon' => '081200000007',
                'status_aktif' => true,
            ]
        );

        $yudo = User::updateOrCreate(
            ['email' => 'yudo@simpel.test'],
            [
                'nama_lengkap' => 'Yudo Sembodo H.L., S.Kom., M.Kom.',
                'username' => 'Yudo',
                'email' => 'yudo@simpel.test',
                'password' => $hashedPassword,
                'role' => 'Manajemen',
                'nip' => '19820923 200701 1 009',
                'telepon' => '081200000008',
                'status_aktif' => true,
            ]
        );

        $kejuruan = Kejuruan::updateOrCreate(
            ['kode_kejuruan' => 'TIK-01'],
            [
                'nama_kejuruan' => 'Teknologi Informasi dan Komunikasi',
                'deskripsi' => 'Kejuruan bidang pengembangan perangkat lunak dan jaringan.',
                'id_ketua_kejuruan' => $dewi->id_user,
            ]
        );

        $dewi->update(['kejuruan_id' => $kejuruan->id_kejuruan]);
        $ongki->update(['kejuruan_id' => $kejuruan->id_kejuruan]);

        $skkni = Skkni::updateOrCreate(
            ['nomor_skkni' => 'SKKNI-TIK-001'],
            [
                'id_kejuruan' => $kejuruan->id_kejuruan,
                'tentang' => 'Junior Web Developer',
                'tahun' => 2024,
                'masih_berlaku' => 'Berlaku',
                'deskripsi' => 'Standar kompetensi kerja nasional Indonesia bidang pengembangan web.',
                'status' => 'berlaku',
                'created_by' => $dewi->id_user,
                'approved_by' => $superadmin->id_user,
            ]
        );

        $unit1 = UnitKompetensi::updateOrCreate(
            ['id_skkni' => $skkni->id_skkni, 'kode_unit' => 'J.620100.001.01'],
            [
                'nama_uk' => 'Menggunakan Struktur Data',
                'jenis_kompetensi' => 'Unit Kompetensi',
                'jenis_standar' => 'Inti',
                'deskripsi' => 'Menerapkan struktur data pada program aplikasi.',
            ]
        );

        $elemen1 = ElemenKompetensi::updateOrCreate(
            ['id_uk' => $unit1->id_uk, 'nama_elemen' => 'Mengidentifikasi struktur data yang dibutuhkan'],
            ['urutan' => 1]
        );

        $kriteriaUnit1 = [
            ['urutan' => 1, 'deskripsi' => 'Kebutuhan struktur data diidentifikasi sesuai spesifikasi program.'],
            ['urutan' => 2, 'deskripsi' => 'Struktur data dipilih sesuai kebutuhan pengolahan data.'],
        ];

        foreach ($kriteriaUnit1 as $kriteria) {
            KriteriaKerja::updateOrCreate(
                ['id_elemen' => $elemen1->id_elemen, 'deskripsi' => $kriteria['deskripsi']],
                ['urutan' => $kriteria['urutan']]
            );
        }

        $elemen2 = ElemenKompetensi::updateOrCreate(
            ['id_uk' => $unit1->id_uk, 'nama_elemen' => 'Menerapkan struktur data pada program'],
            ['urutan' => 2]
        );

        KriteriaKerja::updateOrCreate(
            ['id_elemen' => $elemen2->id_elemen, 'deskripsi' => 'Struktur data diterapkan pada kode program tanpa kesalahan.'],
            ['urutan' => 1]
        );

        $unit2 = UnitKompetensi::updateOrCreate(
            ['id_skkni' => $skkni->id_skkni, 'kode_unit' => 'J.620100.002.01'],
            [
                'nama_uk' => 'Mengimplementasikan User Interface',
                'jenis_kompetensi' => 'Unit Kompetensi',
                'jenis_standar' => 'Inti',
                'deskripsi' => 'Membangun antarmuka aplikasi sesuai rancangan.',
            ]
        );

        $pelatihan = Pelatihan::updateOrCreate(
            ['kode_pelatihan' => 'PLT-2026-001'],
            [
                'id_kejuruan' => $kejuruan->id_kejuruan,
                'id_skkni' => $skkni->id_skkni,
                'nama_pelatihan' => 'Pelatihan Junior Web Developer Angkatan 1',
                'kualifikasi_jenjang' => '-',
                'tahap' => 'Tahap I',
                'jenis_pendanaan' => 'APBD',
                'tahun_anggaran' => '2026',
                'deskripsi' => 'Pelatihan intensif 40 jam untuk calon web developer.',
                'tanggal_mulai' => now()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->addMonths(2)->toDateString(),
                'status' => 'berjalan',
                'id_penanggung_jawab' => $ongki->id_user,
                'id_kepala_upt' => $isman->id_user,
                'id_kasi_ps' => $yudo->id_user,
                'created_by' => $dewi->id_user,
            ]
        );

        $pelatihan2 = Pelatihan::updateOrCreate(
            ['kode_pelatihan' => 'PLT-2026-002'],
            [
                'id_kejuruan' => $kejuruan->id_kejuruan,
                'id_skkni' => $skkni->id_skkni,
                'nama_pelatihan' => 'Pelatihan Junior Web Developer Angkatan 2',
                'kualifikasi_jenjang' => '-',
                'tahap' => 'Tahap II',
                'jenis_pendanaan' => 'APBD',
                'tahun_anggaran' => '2026',
                'deskripsi' => 'Pelatihan lanjutan pengembangan antarmuka web modern.',
                'tanggal_mulai' => now()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->addMonths(2)->toDateString(),
                'status' => 'berjalan',
                'id_penanggung_jawab' => $dewi->id_user,
                'id_kepala_upt' => $isman->id_user,
                'id_kasi_ps' => $yudo->id_user,
                'created_by' => $dewi->id_user,
            ]
        );

        $legacyEmails = [
            'ketua@simpel.test',
            'pj@simpel.test',
            'tim@simpel.test',
            'instruktur@simpel.test',
            'instruktur2@simpel.test',
            'manajemen@simpel.test',
            'kepalaupt@simpel.test',
            'kepalakasi@simpel.test',
        ];
        $legacyUserIds = User::whereIn('email', $legacyEmails)->pluck('id_user')->all();
        if ($legacyUserIds !== []) {
            Penugasan::whereIn('user_id', $legacyUserIds)->delete();
            User::whereIn('id_user', $legacyUserIds)->delete();
        }

        Penugasan::whereIn('user_id', [$dewi->id_user, $ongki->id_user])->delete();

        foreach ([
            [
                'user_id' => $dewi->id_user,
                'sub_role' => 'ketua_kejuruan',
                'pelatihan_id' => null,
                'kejuruan_id' => $kejuruan->id_kejuruan,
            ],
            [
                'user_id' => $dewi->id_user,
                'sub_role' => 'tim',
                'pelatihan_id' => $pelatihan->id_pelatihan,
                'kejuruan_id' => null,
            ],
            [
                'user_id' => $ongki->id_user,
                'sub_role' => 'pj',
                'pelatihan_id' => $pelatihan->id_pelatihan,
                'kejuruan_id' => null,
            ],
            [
                'user_id' => $ongki->id_user,
                'sub_role' => 'tim',
                'pelatihan_id' => $pelatihan2->id_pelatihan,
                'kejuruan_id' => null,
            ],
        ] as $penugasan) {
            Penugasan::create(array_merge($penugasan, [
                'ditunjuk_oleh' => $dewi->id_user,
                'status' => Penugasan::STATUS_AKTIF,
            ]));
        }

        $kurikulum = Kurikulum::updateOrCreate(
            ['id_pelatihan' => $pelatihan->id_pelatihan, 'kode_materi' => 'MAT-01'],
            [
                'id_uk' => $unit1->id_uk,
                'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
                'id_instruktur' => $dewi->id_user,
                'nama_instruktur' => $dewi->nama_lengkap,
                'nama_materi' => 'Dasar Struktur Data',
                'teori_jam' => 4,
                'praktek_jam' => 8,
                'total_jam' => 12,
                'uraian_materi' => 'Array, linked list, stack, dan queue.',
                'created_by' => $ongki->id_user,
            ]
        );

        Kurikulum::updateOrCreate(
            ['id_pelatihan' => $pelatihan->id_pelatihan, 'kode_materi' => 'Soft Skill'],
            [
                'id_uk' => null,
                'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
                'id_instruktur' => $ongki->id_user,
                'nama_instruktur' => $ongki->nama_lengkap,
                'nama_materi' => 'Soft Skill',
                'teori_jam' => 8,
                'praktek_jam' => 12,
                'total_jam' => 20,
                'uraian_materi' => 'Etika kerja, komunikasi efektif, dan kesiapan industri.',
                'created_by' => $ongki->id_user,
            ]
        );

        Kurikulum::updateOrCreate(
            ['id_pelatihan' => $pelatihan->id_pelatihan, 'kode_materi' => 'FMD'],
            [
                'id_uk' => null,
                'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
                'id_instruktur' => null,
                'nama_instruktur' => 'Tim Pembina FMD',
                'nama_materi' => 'FMD (Fisik, Mental, Disiplin)',
                'teori_jam' => 4,
                'praktek_jam' => 12,
                'total_jam' => 16,
                'uraian_materi' => 'Pembinaan kedisiplinan dan ketahanan kerja peserta.',
                'created_by' => $ongki->id_user,
            ]
        );

        Kurikulum::updateOrCreate(
            ['id_pelatihan' => $pelatihan2->id_pelatihan, 'kode_materi' => 'MAT-02'],
            [
                'id_uk' => $unit2->id_uk,
                'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
                'id_instruktur' => $dewi->id_user,
                'nama_instruktur' => $dewi->nama_lengkap,
                'nama_materi' => 'Implementasi User Interface',
                'teori_jam' => 4,
                'praktek_jam' => 8,
                'total_jam' => 12,
                'uraian_materi' => 'Perancangan komponen antarmuka responsif.',
                'created_by' => $ongki->id_user,
            ]
        );

        JadwalPelajaran::updateOrCreate(
            [
                'id_pelatihan' => $pelatihan->id_pelatihan,
                'topik' => 'Praktik Struktur Data',
            ],
            [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'id_instruktur' => $dewi->id_user,
                'tanggal' => now()->addWeek()->toDateString(),
                'waktu_mulai' => '08:00:00',
                'waktu_selesai' => '12:00:00',
                'sesi_jp' => 4,
                'ruangan' => 'Lab Komputer 1',
                'metode' => 'Praktik',
            ]
        );

        JadwalPelajaran::updateOrCreate(
            [
                'id_pelatihan' => $pelatihan->id_pelatihan,
                'topik' => 'Pendampingan Praktik Struktur Data',
            ],
            [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'id_instruktur' => $ongki->id_user,
                'tanggal' => now()->addWeek()->addDay()->toDateString(),
                'waktu_mulai' => '08:00:00',
                'waktu_selesai' => '12:00:00',
                'sesi_jp' => 4,
                'ruangan' => 'Lab Komputer 1',
                'metode' => 'Praktik',
            ]
        );

        BarangPelatihan::updateOrCreate(
            ['id_pelatihan' => $pelatihan->id_pelatihan, 'nama_bahan_baku' => 'Laptop Peserta'],
            [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'id_uk' => $kurikulum->id_uk,
                'kategori' => 'alat',
                'jumlah_pakai' => 20,
                'satuan' => 'unit',
                'spesifikasi' => 'RAM 8GB, SSD 256GB',
                'status' => 'tersedia',
                'keterangan' => 'Disiapkan oleh laboratorium.',
            ]
        );

        $siswa = Siswa::updateOrCreate(
            ['nomor_induk' => 'SISWA-001'],
            [
                'id_pelatihan' => $pelatihan->id_pelatihan,
                'nama' => 'Fajar Peserta',
                'email' => 'fajar@example.com',
                'telepon' => '081300000001',
                'instansi_asal' => 'SMK Negeri 1',
            ]
        );

        Penilaian::updateOrCreate(
            ['id_siswa' => $siswa->id_siswa, 'id_kurikulum' => $kurikulum->id_kurikulum],
            [
                'id_pelatihan' => $pelatihan->id_pelatihan,
                'nama_peserta' => $siswa->nama,
                'id_instruktur' => $dewi->id_user,
                'nilai_teori' => 85,
                'nilai_praktek' => 90,
                'nilai_sikap' => 88,
                'nilai_akhir' => 88.1,
                'predikat' => 'Kompeten',
                'catatan' => 'Peserta aktif dan cepat memahami materi.',
            ]
        );

        Pembiayaan::updateOrCreate(
            ['id_pelatihan' => $pelatihan->id_pelatihan, 'uraian' => 'Honor Instruktur'],
            [
                'id_uk' => $unit1->id_uk,
                'kategori' => 'honor',
                'jumlah' => 1,
                'satuan' => 'orang',
                'harga_satuan' => 1500000,
                'total_biaya' => 1500000,
                'sumber_dana' => 'APBD',
                'status' => 'disetujui',
                'keterangan' => 'Honor instruktur utama pelatihan.',
            ]
        );
    }
}
