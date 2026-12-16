<?php

namespace Tests\Feature;

use App\Models\ElemenKompetensi;
use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\KriteriaKerja;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Siswa;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaseEmpatPenilaianKukDanPdfTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function setupPelatihanDenganKuk(): array
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();

        $skkni = Skkni::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-KUK-'.uniqid(),
            'tahun' => 2026,
            'tentang' => 'SKKNI Uji Matriks KUK',
            'masih_berlaku' => 'Berlaku',
            'status' => 'berlaku',
        ]);

        $unit = UnitKompetensi::create([
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'J.620100.001.01',
            'nama_uk' => 'Menggunakan Struktur Data',
            'jenis_kompetensi' => 'Unit Kompetensi',
        ]);

        $elemen = ElemenKompetensi::create([
            'id_uk' => $unit->id_uk,
            'nama_elemen' => 'Mengidentifikasi konsep data dan struktur data',
            'urutan' => 1,
        ]);

        $kuk1 = KriteriaKerja::create([
            'id_elemen' => $elemen->id_elemen,
            'deskripsi' => 'Konsep tipe data dijelaskan dengan tepat',
            'urutan' => 1,
        ]);

        $kuk2 = KriteriaKerja::create([
            'id_elemen' => $elemen->id_elemen,
            'deskripsi' => 'Struktur data dipilih sesuai kasus',
            'urutan' => 2,
        ]);

        $pelatihan = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'id_skkni' => $skkni->id_skkni,
            'kode_pelatihan' => 'PLT-KUK-'.uniqid(),
            'nama_pelatihan' => 'Pelatihan Uji Matriks KUK',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
            'id_penanggung_jawab' => $instruktur->id_user,
        ]);

        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit->id_uk,
            'kode_materi' => $unit->kode_unit,
            'nama_materi' => $unit->nama_uk,
            'uraian_materi' => 'Pembelajaran struktur data',
            'teori_jam' => 2,
            'praktek_jam' => 6,
            'total_jam' => 8,
        ]);

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-21',
            'jp_mulai' => 1,
            'jp_selesai' => 4,
            'jumlah_jp' => 4,
            'durasi_menit' => 180,
            'sesi_jp' => 4,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '11:00:00',
            'ruangan' => 'Lab KUK',
            'topik' => 'Struktur Data Dasar',
            'metode' => 'Hard Skill',
        ]);

        $siswa = Siswa::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nomor_induk' => 'SISWA-KUK-'.uniqid(),
            'nama' => 'Peserta Uji KUK',
        ]);

        return [$pelatihan, $kurikulum, $instruktur, $siswa, $kuk1, $kuk2, $skkni];
    }

    public function test_instruktur_dapat_menyimpan_penilaian_kuk_3_kesempatan_dan_sinkronisasi_hasil_akhir(): void
    {
        [$pelatihan, $kurikulum, $instruktur, $siswa, $kuk1, $kuk2] = $this->setupPelatihanDenganKuk();

        $this->actingAs($instruktur)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee('Matriks Penilaian KUK (3x Uji)')
            ->assertSee('Download PDF Penilaian')
            ->assertSee('EK 1')
            ->assertSee('1.1')
            ->assertSee('1.2')
            ->assertSee('Simpan Matriks KUK');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                        'percobaan_2' => '',
                        'percobaan_3' => '',
                    ],
                    $kuk2->id_kriteria => [
                        'percobaan_1' => 'BK',
                        'percobaan_2' => '',
                        'percobaan_3' => '',
                    ],
                ],
            ],
        ])->assertRedirect(route('pelatihans.units.show', [$pelatihan, $kurikulum]));

        $this->assertDatabaseHas('penilaian_kuk', [
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
            'id_kriteria' => $kuk2->id_kriteria,
            'percobaan_1' => 'BK',
            'percobaan_2' => null,
        ]);

        $this->assertDatabaseHas('penilaian', [
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
            'predikat' => 'Belum Kompeten',
        ]);

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                        'percobaan_2' => '',
                        'percobaan_3' => '',
                    ],
                    $kuk2->id_kriteria => [
                        'percobaan_1' => 'BK',
                        'percobaan_2' => 'K',
                        'percobaan_3' => '',
                    ],
                ],
            ],
        ])->assertRedirect(route('pelatihans.units.show', [$pelatihan, $kurikulum]));

        $this->assertDatabaseHas('penilaian_kuk', [
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
            'id_kriteria' => $kuk2->id_kriteria,
            'percobaan_1' => 'BK',
            'percobaan_2' => 'K',
        ]);

        $this->assertDatabaseHas('penilaian', [
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
            'predikat' => 'Kompeten',
        ]);
    }

    public function test_validasi_anti_idor_dan_pembatasan_role_pada_penilaian_kuk(): void
    {
        [$pelatihan, $kurikulum, $instruktur, $siswa, $kuk1, $kuk2, $skkni] = $this->setupPelatihanDenganKuk();
        $superadmin = User::where('role', 'Super Admin')->firstOrFail();
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();

        $pelatihanLain = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => 'PLT-KUK-LAIN-'.uniqid(),
            'nama_pelatihan' => 'Pelatihan Lain Uji KUK',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
        ]);

        $unitLain = UnitKompetensi::create([
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'J.620100.999.01',
            'nama_uk' => 'Unit Lain Uji',
            'jenis_kompetensi' => 'Unit Kompetensi',
        ]);

        $elemenLain = ElemenKompetensi::create([
            'id_uk' => $unitLain->id_uk,
            'nama_elemen' => 'Elemen Unit Lain',
            'urutan' => 1,
        ]);

        $kukLain = KriteriaKerja::create([
            'id_elemen' => $elemenLain->id_elemen,
            'deskripsi' => 'KUK Unit Lain',
            'urutan' => 1,
        ]);

        $kurikulumLain = Kurikulum::create([
            'id_pelatihan' => $pelatihanLain->id_pelatihan,
            'id_uk' => $unitLain->id_uk,
            'kode_materi' => 'UNIT-LAIN',
            'nama_materi' => 'Unit Pelatihan Lain',
            'uraian_materi' => 'Uraian lain',
            'teori_jam' => 2,
            'praktek_jam' => 2,
            'total_jam' => 4,
        ]);

        $siswaLain = Siswa::create([
            'id_pelatihan' => $pelatihanLain->id_pelatihan,
            'nomor_induk' => 'SISWA-LAIN-'.uniqid(),
            'nama' => 'Siswa Pelatihan Lain',
        ]);

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'INVALID',
                    ],
                ],
            ],
        ])->assertSessionHasErrors('penilaian.'.$siswa->id_siswa.'.'.$kuk1->id_kriteria.'.percobaan_1');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswaLain->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                    ],
                ],
            ],
        ])->assertSessionHasErrors('penilaian');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kukLain->id_kriteria => [
                        'percobaan_1' => 'K',
                    ],
                ],
            ],
        ])->assertSessionHasErrors('penilaian');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulumLain]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                    ],
                ],
            ],
        ])->assertNotFound();

        $this->actingAs($superadmin)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                    ],
                ],
            ],
        ])->assertForbidden();

        $this->actingAs($manajemen)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee('Matriks Penilaian KUK (3x Uji)')
            ->assertDontSee('Simpan Matriks KUK');

        $this->actingAs($manajemen)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                    ],
                ],
            ],
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('penilaian_kuk', [
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
        ]);
    }

    public function test_export_pdf_penilaian_berbasis_kompetensi_valid_anti_idor_dan_akses_manajemen(): void
    {
        [$pelatihan, $kurikulum, $instruktur, $siswa, $kuk1, $kuk2, $skkni] = $this->setupPelatihanDenganKuk();
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $superadmin = User::where('role', 'Super Admin')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();

        $pelatihanLain = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => 'PLT-PDF-LAIN-'.uniqid(),
            'nama_pelatihan' => 'Pelatihan Lain PDF',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
        ]);

        $kurikulumLain = Kurikulum::create([
            'id_pelatihan' => $pelatihanLain->id_pelatihan,
            'kode_materi' => 'UNIT-PDF-LAIN',
            'nama_materi' => 'Unit Lain PDF',
            'uraian_materi' => 'Uraian lain',
            'teori_jam' => 2,
            'praktek_jam' => 2,
            'total_jam' => 4,
        ]);

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
            'penilaian' => [
                $siswa->id_siswa => [
                    $kuk1->id_kriteria => [
                        'percobaan_1' => 'K',
                    ],
                    $kuk2->id_kriteria => [
                        'percobaan_1' => 'BK',
                        'percobaan_2' => 'K',
                    ],
                ],
            ],
        ])->assertRedirect();

        $pdfInstruktur = $this->actingAs($instruktur)->get(route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kurikulum]));
        $pdfInstruktur->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfInstruktur->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfInstruktur->getContent());

        $this->actingAs($instruktur)
            ->get(route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kurikulumLain]))
            ->assertNotFound();

        $this->flushSession();

        $pdfManajemen = $this->actingAs($manajemen)->get(route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kurikulum]));
        $pdfManajemen->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfManajemen->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfManajemen->getContent());

        $this->flushSession();

        $pdfAdmin = $this->actingAs($superadmin)->get(route('pelatihans.units.penilaian.export-pdf', [$pelatihan, $kurikulum]));
        $pdfAdmin->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfAdmin->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfAdmin->getContent());
    }
}
