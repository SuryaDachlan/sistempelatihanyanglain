<?php

namespace Tests\Feature;

use App\Models\BarangPelatihan;
use App\Models\ElemenKompetensi;
use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\KriteriaKerja;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\Siswa;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimAksesDanSiswaTabTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function createPelatihanDenganUnitDanKuk(string $kode): array
    {
        $kejuruan = Kejuruan::firstOrFail();
        $dewi = User::where('username', 'Dewi')->firstOrFail();

        $skkni = Skkni::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-TIM-'.uniqid(),
            'tahun' => 2026,
            'tentang' => 'SKKNI Uji Tim '.$kode,
            'masih_berlaku' => 'Berlaku',
            'status' => 'berlaku',
            'created_by' => $dewi->id_user,
        ]);

        $unit = UnitKompetensi::create([
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'J.620100.888.01',
            'nama_uk' => 'Mengelola Basis Data '.$kode,
            'jenis_kompetensi' => 'Unit Kompetensi',
        ]);

        $elemen = ElemenKompetensi::create([
            'id_uk' => $unit->id_uk,
            'nama_elemen' => 'Merancang tabel relasional',
            'urutan' => 1,
        ]);

        $kuk = KriteriaKerja::create([
            'id_elemen' => $elemen->id_elemen,
            'deskripsi' => 'Skema relasi disusun sesuai kebutuhan',
            'urutan' => 1,
        ]);

        $pelatihan = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'id_skkni' => $skkni->id_skkni,
            'kode_pelatihan' => $kode,
            'nama_pelatihan' => 'Pelatihan Tim '.$kode,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
            'id_penanggung_jawab' => $dewi->id_user,
            'created_by' => $dewi->id_user,
        ]);

        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit->id_uk,
            'kode_materi' => 'MAT-TIM-01',
            'nama_materi' => 'Basis Data Terapan '.$kode,
            'uraian_materi' => 'Uraian basis data',
            'teori_jam' => 4,
            'praktek_jam' => 6,
            'total_jam' => 10,
            'created_by' => $dewi->id_user,
        ]);

        $siswa = Siswa::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nomor_induk' => 'SIS-TIM-'.uniqid(),
            'nama' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'telepon' => '081234500001',
            'instansi_asal' => 'SMK Negeri 3 Surabaya',
        ]);

        return [$pelatihan, $kurikulum, $siswa, $unit, $kuk];
    }

    public function test_sub_role_tim_memiliki_akses_penuh_operasional_dan_terisolasi_anti_idor(): void
    {
        [$pelatihanA, $kurikulumA, $siswaA, $unitA, $kukA] = $this->createPelatihanDenganUnitDanKuk('PLT-TIM-A');
        [$pelatihanB, $kurikulumB, $siswaB, , $kukB] = $this->createPelatihanDenganUnitDanKuk('PLT-TIM-B');

        $ongki = User::where('username', 'Ongki')->firstOrFail();
        $dewi = User::where('username', 'Dewi')->firstOrFail();
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();

        $penugasanTim = Penugasan::create([
            'user_id' => $ongki->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihanA->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $dewi->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $session = [Penugasan::SESSION_KEY => $penugasanTim->id];

        $this->actingAs($ongki)
            ->withSession($session)
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'siswa']))
            ->assertOk()
            ->assertSee('Kurikulum & Logistik: Bisa', false)
            ->assertSee('Penilaian Siswa: Bisa', false)
            ->assertSee('Tambah Item Kurikulum')
            ->assertSee('Tambah Jadwal Sesi')
            ->assertSee('Tambah Barang / Bahan')
            ->assertSee('Ubah Data Siswa')
            ->assertSee('Daftarkan Siswa')
            ->assertSee('Penilaian Unit');

        $this->actingAs($ongki)
            ->withSession($session)
            ->get(route('pelatihans.units.show', [$pelatihanA, $kurikulumA]))
            ->assertOk()
            ->assertSee('Tambah Barang Unit')
            ->assertSee('Simpan Status Kompetensi')
            ->assertSee('Simpan Matriks KUK')
            ->assertDontSee('Mode Baca (Read-Only)');

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('kurikulums.store', $pelatihanA), [
                'tab' => 'kurikulum',
                'unit_kompetensi_id' => $unitA->id_uk,
                'kode_materi' => 'MAT-TIM-NEW',
                'nama_materi' => 'Materi Baru Oleh Tim',
                'teori_jam' => 2,
                'praktek_jam' => 4,
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'kurikulum']));

        $kurikulumBaru = Kurikulum::where('kode_materi', 'MAT-TIM-NEW')->firstOrFail();

        $this->actingAs($ongki)
            ->withSession($session)
            ->put(route('kurikulums.update', $kurikulumBaru), [
                'tab' => 'kurikulum',
                'unit_kompetensi_id' => $unitA->id_uk,
                'kode_materi' => 'MAT-TIM-NEW',
                'nama_materi' => 'Materi Diubah Oleh Tim',
                'teori_jam' => 3,
                'praktek_jam' => 5,
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'kurikulum']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('jadwals.store', $pelatihanA), [
                'tab' => 'jadwal',
                'kurikulum_id' => $kurikulumA->id_kurikulum,
                'instruktur_id' => $ongki->id_user,
                'tanggal' => '2026-12-15',
                'jp_mulai' => 1,
                'jp_selesai' => 4,
                'ruangan' => 'Lab Tim 01',
                'topik' => 'Jadwal Oleh Tim',
                'metode' => 'Soft Skill',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'jadwal']));

        $jadwalTim = JadwalPelajaran::where('id_pelatihan', $pelatihanA->id_pelatihan)
            ->where('topik', 'Jadwal Oleh Tim')
            ->firstOrFail();

        $this->actingAs($ongki)
            ->withSession($session)
            ->put(route('jadwals.update', $jadwalTim), [
                'tab' => 'jadwal',
                'kurikulum_id' => $kurikulumA->id_kurikulum,
                'instruktur_id' => $ongki->id_user,
                'tanggal' => '2026-12-15',
                'jp_mulai' => 1,
                'jp_selesai' => 5,
                'ruangan' => 'Lab Tim 02',
                'topik' => 'Jadwal Tim Revisi',
                'metode' => 'Hard Skill',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'jadwal']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('barangs.store', $pelatihanA), [
                'id_kurikulum' => $kurikulumA->id_kurikulum,
                'redirect_context' => 'unit',
                'redirect_kurikulum_id' => $kurikulumA->id_kurikulum,
                'nama_barang' => 'Router Latih Tim',
                'kategori' => 'alat',
                'jumlah' => 5,
                'satuan' => 'Unit',
                'status' => 'diajukan',
            ])
            ->assertRedirect(route('pelatihans.units.show', [$pelatihanA, $kurikulumA]));

        $barangTim = BarangPelatihan::where('id_pelatihan', $pelatihanA->id_pelatihan)
            ->where('nama_bahan_baku', 'Router Latih Tim')
            ->firstOrFail();

        $this->actingAs($ongki)
            ->withSession($session)
            ->put(route('barangs.update', $barangTim), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'nama_barang' => 'Router Latih Tim Revisi',
                'kategori' => 'alat',
                'jumlah' => 6,
                'satuan' => 'Unit',
                'status' => 'tersedia',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'barang']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('siswas.store', $pelatihanA), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => 'SIS-TIM-NEW',
                'nama' => 'Raka Tim',
                'email' => 'raka@example.com',
                'telepon' => '081900000011',
                'instansi_asal' => 'SMA Negeri 1',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'siswa']));

        $siswaBaru = Siswa::where('nomor_induk', 'SIS-TIM-NEW')->firstOrFail();

        $this->actingAs($ongki)
            ->withSession($session)
            ->put(route('siswas.update', $siswaBaru), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => 'SIS-TIM-NEW',
                'nama' => 'Raka Tim Diubah',
                'email' => 'raka.diubah@example.com',
                'telepon' => '081900000022',
                'instansi_asal' => 'SMK Negeri 4',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'siswa']));

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $siswaBaru->id_siswa,
            'nama' => 'Raka Tim Diubah',
            'email' => 'raka.diubah@example.com',
            'telepon' => '081900000022',
            'instansi_asal' => 'SMK Negeri 4',
        ]);

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('penilaians.store', $siswaBaru), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'kurikulum_id' => $kurikulumA->id_kurikulum,
                'status_kompetensi' => 'K',
                'catatan' => 'Dinilai oleh Tim',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'siswa']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('pelatihans.units.penilaians.store', [$pelatihanA, $kurikulumA]), [
                'id_siswa' => $siswaA->id_siswa,
                'status' => 'K',
                'catatan' => 'Lulus unit dari Tim',
            ])
            ->assertRedirect(route('pelatihans.units.show', [$pelatihanA, $kurikulumA]));

        $this->actingAs($ongki)
            ->withSession($session)
            ->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihanA, $kurikulumA]), [
                'penilaian' => [
                    $siswaA->id_siswa => [
                        $kukA->id_kriteria => [
                            'percobaan_1' => 'K',
                            'percobaan_2' => '',
                            'percobaan_3' => '',
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('pelatihans.units.show', [$pelatihanA, $kurikulumA]));

        $this->assertDatabaseHas('penilaian_kuk', [
            'id_kurikulum' => $kurikulumA->id_kurikulum,
            'id_siswa' => $siswaA->id_siswa,
            'id_kriteria' => $kukA->id_kriteria,
            'percobaan_1' => 'K',
        ]);

        foreach ([
            route('pelatihans.jadwals.export-csv', $pelatihanA),
            route('pelatihans.barangs.export-csv', $pelatihanA),
        ] as $csvRoute) {
            $this->actingAs($ongki)->withSession($session)->get($csvRoute)->assertOk();
        }

        foreach ([
            route('pelatihans.jadwals.export-pdf', $pelatihanA),
            route('pelatihans.laporan-mengajar.export-pdf', $pelatihanA),
            route('pelatihans.matrik.export-pdf', $pelatihanA),
            route('pelatihans.barangs.export-pdf', $pelatihanA),
            route('pelatihans.units.barangs.export-pdf', [$pelatihanA, $kurikulumA]),
            route('pelatihans.units.penilaian.export-pdf', [$pelatihanA, $kurikulumA]),
        ] as $pdfRoute) {
            $pdf = $this->actingAs($ongki)->withSession($session)->get($pdfRoute);
            $pdf->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
        }

        $this->actingAs($ongki)
            ->withSession($session)
            ->delete(route('barangs.destroy', $barangTim), ['tab' => 'barang', 'redirect_context' => 'pelatihan'])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'barang']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->delete(route('jadwals.destroy', $jadwalTim), ['tab' => 'jadwal'])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'jadwal']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->delete(route('kurikulums.destroy', $kurikulumBaru), ['tab' => 'kurikulum'])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'kurikulum']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->delete(route('siswas.destroy', $siswaBaru), ['tab' => 'siswa', 'manage_siswa' => '1'])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihanA, 'tab' => 'siswa']));

        $this->actingAs($ongki)
            ->withSession($session)
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihanB, 'tab' => 'siswa']))
            ->assertOk()
            ->assertSee('Kurikulum & Logistik: Kunci', false)
            ->assertSee('Penilaian Siswa: Kunci', false);

        $this->actingAs($ongki)->withSession($session)->post(route('kurikulums.store', $pelatihanB), [
            'kode_materi' => 'IDOR',
            'nama_materi' => 'Ilegal',
            'teori_jam' => 1,
            'praktek_jam' => 1,
        ])->assertForbidden();

        $this->actingAs($ongki)->withSession($session)->post(route('jadwals.store', $pelatihanB), [
            'tanggal' => '2026-12-20',
            'jp_mulai' => 1,
            'jp_selesai' => 2,
            'ruangan' => 'X',
            'topik' => 'X',
            'metode' => 'Teori',
        ])->assertForbidden();

        $this->actingAs($ongki)->withSession($session)->post(route('barangs.store', $pelatihanB), [
            'nama_barang' => 'Ilegal',
            'kategori' => 'alat',
            'jumlah' => 1,
            'satuan' => 'Unit',
            'status' => 'diajukan',
        ])->assertForbidden();

        $this->actingAs($ongki)->withSession($session)->post(route('siswas.store', $pelatihanB), [
            'nomor_induk' => 'IDOR-SIS',
            'nama' => 'Ilegal',
        ])->assertForbidden();

        $this->actingAs($ongki)->withSession($session)->post(route('penilaians.store', $siswaB), [
            'kurikulum_id' => $kurikulumB->id_kurikulum,
            'status_kompetensi' => 'K',
        ])->assertForbidden();

        $this->actingAs($ongki)->withSession($session)->post(route('pelatihans.units.penilaians.store', [$pelatihanB, $kurikulumB]), [
            'id_siswa' => $siswaB->id_siswa,
            'status' => 'K',
        ])->assertForbidden();

        $this->actingAs($ongki)->withSession($session)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihanB, $kurikulumB]), [
            'penilaian' => [
                $siswaB->id_siswa => [
                    $kukB->id_kriteria => ['percobaan_1' => 'K'],
                ],
            ],
        ])->assertForbidden();

        $this->flushSession();

        $this->actingAs($manajemen)->post(route('siswas.store', $pelatihanA), [
            'nomor_induk' => 'MNJ-BLOCK',
            'nama' => 'Tidak Sah',
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_tab_siswa_menampilkan_urutan_kuk_nilai_lalu_daftar_ringkas_dan_mode_ubah_data_siswa(): void
    {
        [$pelatihan, $kurikulum, $siswa] = $this->createPelatihanDenganUnitDanKuk('PLT-SISWA-UI');
        $dewi = User::where('username', 'Dewi')->firstOrFail();

        $penugasanTim = Penugasan::create([
            'user_id' => $dewi->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $dewi->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $response = $this->actingAs($dewi)
            ->withSession([Penugasan::SESSION_KEY => $penugasanTim->id])
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'siswa']));

        $response->assertOk()
            ->assertSee('KUK Nilai')
            ->assertSee('Daftar Penilaian Siswa')
            ->assertSee('Ubah Data Siswa')
            ->assertDontSee('Buka Daftar Unit')
            ->assertSee('Tabel Siswa')
            ->assertSee('Tabel Penilaian')
            ->assertSee('Nama')
            ->assertSee('Email')
            ->assertSee('No HP')
            ->assertSee('Asal Sekolah/Instansi')
            ->assertSee($siswa->nama)
            ->assertSee($siswa->email)
            ->assertSee($siswa->telepon)
            ->assertSee($siswa->instansi_asal);

        $html = $response->getContent();
        $kukPos = strpos($html, 'KUK Nilai');
        $daftarPos = strpos($html, 'Daftar Penilaian Siswa');
        $this->assertNotFalse($kukPos);
        $this->assertNotFalse($daftarPos);
        $this->assertLessThan($daftarPos, $kukPos);

        $kurikulumSectionStart = strpos($html, 'x-show="tab === \'kurikulum\'"');
        $jadwalSectionStart = strpos($html, 'x-show="tab === \'jadwal\'"');
        $siswaSectionStart = strpos($html, 'x-show="tab === \'siswa\'"');
        $this->assertNotFalse($kurikulumSectionStart);
        $this->assertNotFalse($jadwalSectionStart);
        $this->assertNotFalse($siswaSectionStart);

        $kurikulumHtml = substr($html, $kurikulumSectionStart, $jadwalSectionStart - $kurikulumSectionStart);
        $siswaHtml = substr($html, $siswaSectionStart);

        $this->assertStringNotContainsString('Penilaian Unit', $kurikulumHtml);
        $this->assertStringContainsString('Penilaian Unit', $siswaHtml);
        $this->assertStringContainsString(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), $siswaHtml);
        $this->assertStringContainsString(route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kurikulum]), $siswaHtml);

        $errorResponse = $this->actingAs($dewi)
            ->withSession([Penugasan::SESSION_KEY => $penugasanTim->id])
            ->followingRedirects()
            ->post(route('siswas.store', $pelatihan), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => '',
                'nama' => 'Siswa Error Validasi',
            ]);

        $errorResponse->assertOk()
            ->assertSee('manageSiswaMode: true', false);
    }
}
