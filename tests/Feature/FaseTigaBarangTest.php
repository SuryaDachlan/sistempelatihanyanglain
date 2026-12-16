<?php

namespace Tests\Feature;

use App\Models\BarangPelatihan;
use App\Models\Kejuruan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class FaseTigaBarangTest extends TestCase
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

    private function createTestPelatihan(Kejuruan $kejuruan, User $instruktur, string $kode): Pelatihan
    {
        return Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => $kode,
            'nama_pelatihan' => 'Pelatihan Uji '.$kode,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
            'id_penanggung_jawab' => $instruktur->id_user,
        ]);
    }

    private function createTestKurikulum(Pelatihan $pelatihan, ?UnitKompetensi $unit, string $kode): Kurikulum
    {
        return Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit?->id_uk,
            'kode_materi' => $kode,
            'nama_materi' => $unit?->nama_uk ?? 'Materi '.$kode,
            'uraian_materi' => 'Uraian materi '.$kode,
            'teori_jam' => 2,
            'praktek_jam' => 6,
            'total_jam' => 8,
        ]);
    }

    public function test_tambah_barang_per_unit_dan_anti_idor(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $unit = UnitKompetensi::first();

        $pelatihanA = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-BRG-A');
        $pelatihanB = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-BRG-B');

        $kurikulumA = $this->createTestKurikulum($pelatihanA, $unit, 'UNIT-BRG-A');
        $kurikulumB = $this->createTestKurikulum($pelatihanB, $unit, 'UNIT-BRG-B');

        $this->asKetua()->post(route('barangs.store', $pelatihanA), [
            'id_kurikulum' => $kurikulumA->id_kurikulum,
            'nama_barang' => 'Kabel UTP Cat 6',
            'kategori' => 'bahan_habis_pakai',
            'jumlah' => 5,
            'satuan' => 'Roll',
            'spesifikasi' => 'Belden 305m',
            'status' => 'diajukan',
            'keterangan' => 'Untuk praktikum jaringan',
        ])->assertRedirect();

        $this->assertDatabaseHas('penggunaan_bahan', [
            'id_pelatihan' => $pelatihanA->id_pelatihan,
            'id_kurikulum' => $kurikulumA->id_kurikulum,
            'nama_bahan_baku' => 'Kabel UTP Cat 6',
        ]);

        $this->asKetua()
            ->get(route('pelatihans.units.show', [$pelatihanA, $kurikulumA]))
            ->assertOk()
            ->assertSee('Barang / Bahan Unit')
            ->assertSee('Kabel UTP Cat 6')
            ->assertSee('Download PDF Bahan Unit');

        $this->asKetua()->post(route('barangs.store', $pelatihanA), [
            'id_kurikulum' => $kurikulumB->id_kurikulum,
            'nama_barang' => 'Barang IDOR Ilegal',
            'kategori' => 'alat',
            'jumlah' => 1,
            'satuan' => 'Unit',
            'status' => 'diajukan',
        ])->assertNotFound();

        $this->assertDatabaseMissing('penggunaan_bahan', [
            'nama_bahan_baku' => 'Barang IDOR Ilegal',
        ]);

        $barang = BarangPelatihan::where('id_pelatihan', $pelatihanA->id_pelatihan)
            ->where('nama_bahan_baku', 'Kabel UTP Cat 6')
            ->firstOrFail();

        $this->asKetua()->put(route('barangs.update', $barang), [
            'id_kurikulum' => $kurikulumA->id_kurikulum,
            'nama_barang' => 'Kabel UTP Cat 6 Revisi',
            'kategori' => 'bahan_habis_pakai',
            'jumlah' => 3,
            'satuan' => 'Roll',
            'status' => 'diajukan',
            'keterangan' => 'Sudah disesuaikan',
        ])->assertRedirect();

        $this->assertDatabaseHas('penggunaan_bahan', [
            'id_bahan' => $barang->id_bahan,
            'nama_bahan_baku' => 'Kabel UTP Cat 6 Revisi',
            'jumlah_pakai' => 3,
        ]);
    }

    public function test_detail_pelatihan_menampilkan_rekap_all_barang_lintas_unit_dan_filter(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-ALL-BRG');
        $kurikulum1 = $this->createTestKurikulum($pelatihan, null, 'MK-01');
        $kurikulum2 = $this->createTestKurikulum($pelatihan, null, 'MK-02');

        BarangPelatihan::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_kurikulum' => $kurikulum1->id_kurikulum,
            'nama_bahan_baku' => 'Tang Krimping RJ45',
            'kategori' => 'alat',
            'jumlah_pakai' => 10,
            'satuan' => 'Unit',
            'status' => 'diajukan',
        ]);

        BarangPelatihan::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_kurikulum' => $kurikulum2->id_kurikulum,
            'nama_bahan_baku' => 'Konektor RJ45 Cat 6',
            'kategori' => 'bahan_habis_pakai',
            'jumlah_pakai' => 2,
            'satuan' => 'Pack',
            'status' => 'disetujui',
        ]);

        $this->asKetua()
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'barang']))
            ->assertOk()
            ->assertSee('All Barang Pelatihan (Semua Unit)')
            ->assertSee('Tang Krimping RJ45')
            ->assertSee('Konektor RJ45 Cat 6')
            ->assertSee('MK-01')
            ->assertSee('MK-02')
            ->assertSee('Filter Unit Kompetensi')
            ->assertSee('Filter Ketersediaan')
            ->assertSee('Export CSV')
            ->assertSee('Download PDF Bahan');
    }

    public function test_export_barang_csv_sesuai_scope_pelatihan_dan_mencegah_formula_injection(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihanA = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-CSV-BRG-A');
        $pelatihanB = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-CSV-BRG-B');
        $kurikulumA = $this->createTestKurikulum($pelatihanA, null, 'MK-CSV-A');

        BarangPelatihan::create([
            'id_pelatihan' => $pelatihanA->id_pelatihan,
            'id_kurikulum' => $kurikulumA->id_kurikulum,
            'nama_bahan_baku' => '=CMD|calc',
            'kategori' => 'atk',
            'jumlah_pakai' => 4,
            'satuan' => 'Rim',
            'status' => 'diajukan',
            'keterangan' => '+SUM(A1:A2)',
        ]);

        BarangPelatihan::create([
            'id_pelatihan' => $pelatihanB->id_pelatihan,
            'nama_bahan_baku' => 'Bahan Rahasia Pelatihan B',
            'kategori' => 'alat',
            'jumlah_pakai' => 1,
            'satuan' => 'Unit',
            'status' => 'diajukan',
        ]);

        $response = $this->asKetua()->get(route('pelatihans.barangs.export-csv', $pelatihanA));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Unit Kompetensi (Matkul)', $csv);
        $this->assertStringContainsString("'=CMD|calc", $csv);
        $this->assertStringContainsString("'+SUM(A1:A2)", $csv);
        $this->assertStringNotContainsString('Bahan Rahasia Pelatihan B', $csv);
    }

    public function test_export_barang_pdf_pelatihan_dan_unit_valid_anti_idor_dan_akses_manajemen(): void
    {
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihanA = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-PDF-BRG-A');
        $pelatihanB = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-PDF-BRG-B');
        $kurikulumA = $this->createTestKurikulum($pelatihanA, null, 'MK-PDF-A');
        $kurikulumB = $this->createTestKurikulum($pelatihanB, null, 'MK-PDF-B');

        BarangPelatihan::create([
            'id_pelatihan' => $pelatihanA->id_pelatihan,
            'id_kurikulum' => $kurikulumA->id_kurikulum,
            'nama_bahan_baku' => 'Solder Listrik 40W',
            'kategori' => 'alat',
            'jumlah_pakai' => 16,
            'satuan' => 'Buah',
            'status' => 'diajukan',
        ]);

        $pdfAllKetua = $this->asKetua()->get(route('pelatihans.barangs.export-pdf', $pelatihanA));
        $pdfAllKetua->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfAllKetua->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfAllKetua->getContent());

        $pdfUnitKetua = $this->asKetua()->get(route('pelatihans.units.barangs.export-pdf', [$pelatihanA, $kurikulumA]));
        $pdfUnitKetua->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfUnitKetua->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfUnitKetua->getContent());

        $this->asKetua()
            ->get(route('pelatihans.units.barangs.export-pdf', [$pelatihanA, $kurikulumB]))
            ->assertNotFound();

        $this->flushSession();

        $pdfAllManajemen = $this->actingAs($manajemen)->get(route('pelatihans.barangs.export-pdf', $pelatihanA));
        $pdfAllManajemen->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfAllManajemen->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfAllManajemen->getContent());

        $pdfUnitManajemen = $this->actingAs($manajemen)->get(route('pelatihans.units.barangs.export-pdf', [$pelatihanA, $kurikulumA]));
        $pdfUnitManajemen->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfUnitManajemen->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdfUnitManajemen->getContent());
    }

    public function test_export_barang_pdf_tidak_membuat_halaman_unit_kosong(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-PDF-NOBLANK');
        $kurikulumIsi = $this->createTestKurikulum($pelatihan, null, 'MK-ISI-01');
        $this->createTestKurikulum($pelatihan, null, 'MK-KOSONG-02');

        BarangPelatihan::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_kurikulum' => $kurikulumIsi->id_kurikulum,
            'nama_bahan_baku' => 'Kabel UTP Cat6',
            'kategori' => 'bahan_habis_pakai',
            'jumlah_pakai' => 2,
            'satuan' => 'Box',
            'status' => 'tersedia',
        ]);

        $capturedPages = [];
        View::composer('pelatihans.barang_pdf', function ($view) use (&$capturedPages): void {
            $capturedPages = $view->getData()['pages'] ?? [];
        });

        $response = $this->asKetua()->get(route('pelatihans.barangs.export-pdf', $pelatihan));
        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertCount(1, $capturedPages);
        $this->assertStringContainsString('MK-ISI-01', $capturedPages[0]['unit_label']);

        $pelatihanKosong = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-PDF-EMPTY');
        $this->createTestKurikulum($pelatihanKosong, null, 'MK-ONLY-EMPTY');

        $capturedEmptyPages = [];
        View::composer('pelatihans.barang_pdf', function ($view) use (&$capturedEmptyPages): void {
            $capturedEmptyPages = $view->getData()['pages'] ?? [];
        });

        $emptyResponse = $this->asKetua()->get(route('pelatihans.barangs.export-pdf', $pelatihanKosong));
        $emptyResponse->assertOk();
        $this->assertStringStartsWith('%PDF', $emptyResponse->getContent());
        $this->assertCount(1, $capturedEmptyPages);
        $this->assertSame('Umum / Tanpa Unit Kompetensi', $capturedEmptyPages[0]['unit_label']);
    }
}
