<?php

namespace Tests\Feature;

use App\Models\BarangPelatihan;
use App\Models\ElemenKompetensi;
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
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class KurikulumResmiDanInlineKukTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function asKetua()
    {
        $ketua = User::where('username', 'Dewi')->firstOrFail();
        $penugasan = $ketua->penugasansAktif()
            ->where('sub_role', 'ketua_kejuruan')
            ->firstOrFail();

        return $this->actingAs($ketua)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id]);
    }

    private function setupPelatihanLengkap(): array
    {
        $kejuruan = Kejuruan::firstOrFail();
        $dewi = User::where('username', 'Dewi')->firstOrFail();

        $skkni = Skkni::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-RESMI-'.uniqid(),
            'tahun' => 2026,
            'tentang' => 'SKKNI Resmi Uji',
            'masih_berlaku' => 'Berlaku',
            'status' => 'berlaku',
            'created_by' => $dewi->id_user,
        ]);

        $unit = UnitKompetensi::create([
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'J.620100.777.01',
            'nama_uk' => 'Mengimplementasikan Algoritma Pemrograman',
            'jenis_kompetensi' => 'Unit Kompetensi',
        ]);

        $elemen = ElemenKompetensi::create([
            'id_uk' => $unit->id_uk,
            'nama_elemen' => 'Menyusun algoritma dasar',
            'urutan' => 1,
        ]);

        $kuk = KriteriaKerja::create([
            'id_elemen' => $elemen->id_elemen,
            'deskripsi' => 'Alur logika program dibuat dengan benar',
            'urutan' => 1,
        ]);

        $pelatihan = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'id_skkni' => $skkni->id_skkni,
            'kode_pelatihan' => 'PLT-RESMI-'.uniqid(),
            'nama_pelatihan' => 'Pelatihan Kurikulum Resmi',
            'kualifikasi_jenjang' => '-',
            'tahap' => 'Tahap I',
            'jenis_pendanaan' => 'APBD',
            'tahun_anggaran' => '2026',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
            'id_penanggung_jawab' => $dewi->id_user,
            'created_by' => $dewi->id_user,
        ]);

        $siswa = Siswa::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nomor_induk' => 'SIS-RESMI-'.uniqid(),
            'nama' => 'Adi Pratama',
            'email' => 'adi@example.com',
            'telepon' => '081234567800',
            'instansi_asal' => 'SMK Negeri 1 Surabaya',
        ]);

        return [$pelatihan, $unit, $kuk, $siswa, $dewi];
    }

    public function test_matriks_kuk_inline_tampil_di_tab_siswa_hanya_kelompok_skkni_dan_simpan_tetap_di_tab_siswa(): void
    {
        [$pelatihan, $unit, $kuk, $siswa, $dewi] = $this->setupPelatihanLengkap();

        $kurikulumSkkni = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit->id_uk,
            'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
            'id_instruktur' => $dewi->id_user,
            'nama_instruktur' => $dewi->nama_lengkap,
            'kode_materi' => $unit->kode_unit,
            'nama_materi' => $unit->nama_uk,
            'teori_jam' => 4,
            'praktek_jam' => 8,
            'total_jam' => 12,
            'uraian_materi' => 'Algoritma dasar',
        ]);

        Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => null,
            'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
            'kode_materi' => 'Soft Skill',
            'nama_materi' => 'Soft Skill Khusus Non-SKKNI',
            'teori_jam' => 4,
            'praktek_jam' => 6,
            'total_jam' => 10,
            'uraian_materi' => 'Soft skill',
        ]);

        Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => null,
            'kelompok' => Kurikulum::KELOMPOK_OJT,
            'kode_materi' => 'OJT',
            'nama_materi' => 'Praktek Kerja Industri OJT',
            'teori_jam' => 0,
            'praktek_jam' => 40,
            'total_jam' => 40,
            'uraian_materi' => 'OJT industri',
        ]);

        $penugasanTim = Penugasan::create([
            'user_id' => $dewi->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'ditunjuk_oleh' => $dewi->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $response = $this->actingAs($dewi)
            ->withSession([Penugasan::SESSION_KEY => $penugasanTim->id])
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'siswa']));

        $response->assertOk();
        $html = $response->getContent();

        $siswaStart = strpos($html, 'x-show="tab === \'siswa\'"');
        $kukStart = strpos($html, 'KUK Nilai', $siswaStart);
        $daftarStart = strpos($html, 'Daftar Penilaian Siswa', $siswaStart);
        $this->assertNotFalse($kukStart);
        $this->assertNotFalse($daftarStart);

        $kukSectionHtml = substr($html, $kukStart, $daftarStart - $kukStart);
        $this->assertStringContainsString($unit->nama_uk, $kukSectionHtml);
        $this->assertStringContainsString('Matriks Penilaian KUK (3x Uji)', $kukSectionHtml);
        $this->assertStringContainsString('Simpan Matriks KUK', $kukSectionHtml);
        $this->assertStringNotContainsString('Soft Skill Khusus Non-SKKNI', $kukSectionHtml);
        $this->assertStringNotContainsString('Praktek Kerja Industri OJT', $kukSectionHtml);

        $saveResponse = $this->actingAs($dewi)
            ->withSession([Penugasan::SESSION_KEY => $penugasanTim->id])
            ->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulumSkkni]), [
                'tab' => 'siswa',
                'redirect_context' => 'pelatihan',
                'active_kuk_unit_id' => $kurikulumSkkni->id_kurikulum,
                'penilaian' => [
                    $siswa->id_siswa => [
                        $kuk->id_kriteria => [
                            'percobaan_1' => 'BK',
                            'percobaan_2' => 'K',
                            'percobaan_3' => '',
                        ],
                    ],
                ],
            ]);

        $expectedRedirect = route('pelatihans.show', [
            'pelatihan' => $pelatihan,
            'tab' => 'siswa',
            'unit' => $kurikulumSkkni->id_kurikulum,
        ]);

        $saveResponse->assertRedirect($expectedRedirect)
            ->assertSessionHas('active_kuk_unit_id', $kurikulumSkkni->id_kurikulum);

        $this->assertDatabaseHas('penilaian_kuk', [
            'id_kurikulum' => $kurikulumSkkni->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
            'id_kriteria' => $kuk->id_kriteria,
            'percobaan_1' => 'BK',
            'percobaan_2' => 'K',
        ]);

        $this->assertDatabaseHas('penilaian', [
            'id_kurikulum' => $kurikulumSkkni->id_kurikulum,
            'id_siswa' => $siswa->id_siswa,
            'predikat' => 'Kompeten',
        ]);

        $this->actingAs($dewi)
            ->withSession([Penugasan::SESSION_KEY => $penugasanTim->id])
            ->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulumSkkni]), [
                'tab' => 'siswa',
                'redirect_context' => 'pelatihan',
                'active_kuk_unit_id' => $kurikulumSkkni->id_kurikulum,
                'penilaian' => [
                    $siswa->id_siswa => [
                        $kuk->id_kriteria => [
                            'percobaan_1' => 'INVALID',
                        ],
                    ],
                ],
            ])
            ->assertRedirect($expectedRedirect)
            ->assertSessionHasErrors('penilaian.'.$siswa->id_siswa.'.'.$kuk->id_kriteria.'.percobaan_1');
    }

    public function test_tab_barang_berdiri_penuh_dengan_dropdown_unit_opsional_dan_redirect_tab_barang(): void
    {
        [$pelatihan, $unit] = $this->setupPelatihanLengkap();

        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit->id_uk,
            'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
            'kode_materi' => $unit->kode_unit,
            'nama_materi' => $unit->nama_uk,
            'teori_jam' => 2,
            'praktek_jam' => 4,
            'total_jam' => 6,
            'uraian_materi' => 'Uraian',
        ]);

        $barangTabUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'barang']);

        $this->asKetua()
            ->get($barangTabUrl)
            ->assertOk()
            ->assertSee('Tambah Barang / Bahan')
            ->assertSee('Tautkan ke Unit Kompetensi (Opsional)')
            ->assertDontSee('Tambah via Unit / Kurikulum');

        $this->asKetua()
            ->post(route('barangs.store', $pelatihan), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'id_kurikulum' => '',
                'nama_barang' => 'Spidol Papan Tulis',
                'kategori' => 'atk',
                'jumlah' => 12,
                'satuan' => 'Buah',
                'status' => 'diajukan',
            ])
            ->assertRedirect($barangTabUrl);

        $barang = BarangPelatihan::where('id_pelatihan', $pelatihan->id_pelatihan)
            ->where('nama_bahan_baku', 'Spidol Papan Tulis')
            ->firstOrFail();

        $this->assertNull($barang->id_kurikulum);

        $this->asKetua()
            ->put(route('barangs.update', $barang), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'nama_barang' => 'Spidol Unit Algoritma',
                'kategori' => 'atk',
                'jumlah' => 10,
                'satuan' => 'Buah',
                'status' => 'tersedia',
            ])
            ->assertRedirect($barangTabUrl);

        $this->assertDatabaseHas('penggunaan_bahan', [
            'id_bahan' => $barang->id_bahan,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'nama_bahan_baku' => 'Spidol Unit Algoritma',
        ]);

        $this->asKetua()
            ->delete(route('barangs.destroy', $barang), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
            ])
            ->assertRedirect($barangTabUrl);
    }

    public function test_kurikulum_tiga_kelompok_header_info_perhitungan_jp_dan_export_pdf_resmi(): void
    {
        [$pelatihan, $unit, , , $dewi] = $this->setupPelatihanLengkap();
        $ongki = User::where('username', 'Ongki')->firstOrFail();
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $superadmin = User::where('role', 'Super Admin')->firstOrFail();

        $kurikulumUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'kurikulum']);

        $this->asKetua()
            ->put(route('pelatihans.kurikulum-info.update', $pelatihan), [
                'tab' => 'kurikulum',
                'kualifikasi_jenjang' => 'Level II Web Programmer',
                'tahap' => 'Tahap III',
                'jenis_pendanaan' => 'APBN',
                'tahun_anggaran' => '2026',
            ])
            ->assertRedirect($kurikulumUrl);

        $this->assertDatabaseHas('pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kualifikasi_jenjang' => 'Level II Web Programmer',
            'tahap' => 'Tahap III',
            'jenis_pendanaan' => 'APBN',
            'tahun_anggaran' => '2026',
        ]);

        $this->asKetua()
            ->post(route('kurikulums.store', $pelatihan), [
                'tab' => 'kurikulum',
                'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
                'unit_kompetensi_id' => $unit->id_uk,
                'kode_materi' => $unit->kode_unit,
                'nama_materi' => $unit->nama_uk,
                'id_instruktur' => $dewi->id_user,
                'teori_jam' => 6,
                'praktek_jam' => 14,
            ])
            ->assertRedirect($kurikulumUrl);

        $this->asKetua()
            ->post(route('kurikulums.store', $pelatihan), [
                'tab' => 'kurikulum',
                'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
                'kode_materi' => 'Soft Skill',
                'nama_materi' => 'Soft Skill',
                'id_instruktur' => $ongki->id_user,
                'teori_jam' => 4,
                'praktek_jam' => 8,
            ])
            ->assertRedirect($kurikulumUrl);

        $this->asKetua()
            ->post(route('kurikulums.store', $pelatihan), [
                'tab' => 'kurikulum',
                'kelompok' => Kurikulum::KELOMPOK_OJT,
                'kode_materi' => 'OJT-01',
                'nama_materi' => 'Pemagangan Industri',
                'nama_instruktur' => 'Pembimbing Industri',
                'teori_jam' => 0,
                'praktek_jam' => 30,
            ])
            ->assertRedirect($kurikulumUrl);

        $this->assertDatabaseHas('kurikulum', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
            'id_uk' => $unit->id_uk,
            'total_jam' => 20,
        ]);

        $this->assertDatabaseHas('kurikulum', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
            'id_uk' => null,
            'total_jam' => 12,
        ]);

        $this->assertDatabaseHas('kurikulum', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kelompok' => Kurikulum::KELOMPOK_OJT,
            'id_uk' => null,
            'total_jam' => 30,
            'nama_instruktur' => 'Pembimbing Industri',
        ]);

        $response = $this->asKetua()->get($kurikulumUrl);
        $response->assertOk()
            ->assertSee('Kurikulum Pelatihan Berbasis Kompetensi')
            ->assertSee('I. KELOMPOK UNIT KOMPETENSI')
            ->assertSee('II. KELOMPOK NON UNIT KOMPETENSI')
            ->assertSee('III. ON THE JOB TRAINING (OJT)')
            ->assertSee('Jumlah I')
            ->assertSee('Jumlah II')
            ->assertSee('Jumlah III')
            ->assertSee('Jumlah I s/d III')
            ->assertSee('62 JP @ 45 menit')
            ->assertSee('Level II Web Programmer')
            ->assertSee('Tahap III')
            ->assertSee('APBN 2026')
            ->assertSee('Pembimbing Industri')
            ->assertDontSee('Sub Kejuruan');

        $pdfKetua = $this->asKetua()->get(route('pelatihans.kurikulums.export-pdf', $pelatihan));
        $pdfKetua->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfKetua->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfKetua->getContent());

        $this->flushSession();

        $pdfManajemen = $this->actingAs($manajemen)->get(route('pelatihans.kurikulums.export-pdf', $pelatihan));
        $pdfManajemen->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfManajemen->getContent());

        $pdfAdmin = $this->actingAs($superadmin)->get(route('pelatihans.kurikulums.export-pdf', $pelatihan));
        $pdfAdmin->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfAdmin->getContent());
    }

    public function test_export_pdf_kurikulum_melewati_kelompok_ojt_kosong_dan_menolak_jika_seluruh_kurikulum_kosong(): void
    {
        [$pelatihan, $unit, , , $dewi] = $this->setupPelatihanLengkap();
        $ongki = User::where('username', 'Ongki')->firstOrFail();
        $kurikulumTabUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'kurikulum']);

        $this->asKetua()
            ->get($kurikulumTabUrl)
            ->assertOk()
            ->assertDontSee('Download PDF Kurikulum');

        $this->asKetua()
            ->get(route('pelatihans.kurikulums.export-pdf', $pelatihan))
            ->assertRedirect($kurikulumTabUrl)
            ->assertSessionHas('error', 'Belum ada data kurikulum untuk diunduh.');

        Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit->id_uk,
            'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
            'id_instruktur' => $dewi->id_user,
            'nama_instruktur' => $dewi->nama_lengkap,
            'kode_materi' => $unit->kode_unit,
            'nama_materi' => $unit->nama_uk,
            'teori_jam' => 6,
            'praktek_jam' => 14,
            'total_jam' => 20,
            'uraian_materi' => 'Unit inti',
        ]);

        Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => null,
            'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
            'id_instruktur' => $ongki->id_user,
            'nama_instruktur' => $ongki->nama_lengkap,
            'kode_materi' => 'Soft Skill',
            'nama_materi' => 'Soft Skill',
            'teori_jam' => 4,
            'praktek_jam' => 8,
            'total_jam' => 12,
            'uraian_materi' => 'Soft skill',
        ]);

        $this->asKetua()
            ->get($kurikulumTabUrl)
            ->assertOk()
            ->assertSee('Download PDF Kurikulum');

        $capturedViewData = [];
        View::composer('pelatihans.kurikulum_pdf', function ($view) use (&$capturedViewData): void {
            $capturedViewData = $view->getData();
        });

        $pdfResponse = $this->asKetua()->get(route('pelatihans.kurikulums.export-pdf', $pelatihan));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $this->assertNotEmpty($capturedViewData);
        $renderedHtml = view('pelatihans.kurikulum_pdf', $capturedViewData)->render();

        $this->assertStringContainsString('I. KELOMPOK UNIT KOMPETENSI', $renderedHtml);
        $this->assertStringContainsString('II. KELOMPOK NON UNIT KOMPETENSI', $renderedHtml);
        $this->assertStringContainsString('Jumlah I', $renderedHtml);
        $this->assertStringContainsString('Jumlah II', $renderedHtml);
        $this->assertStringContainsString('Jumlah I s/d II', $renderedHtml);
        $this->assertStringNotContainsString('III. ON THE JOB TRAINING (OJT)', $renderedHtml);
        $this->assertStringNotContainsString('Jumlah III', $renderedHtml);
    }
}
