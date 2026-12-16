<?php

namespace Tests\Feature;

use App\Http\Controllers\JadwalController;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

class JadwalDanLaporanRevisiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function superadmin(): User
    {
        return User::where('role', 'Super Admin')->firstOrFail();
    }

    public function test_jadwal_menampilkan_pagi_siang_unit_kompetensi_dan_laporan_mengajar_tanpa_metode(): void
    {
        $pelatihan = Pelatihan::firstOrFail();
        $pj = User::create([
            'nama_lengkap' => 'Uji PJ Jadwal Revisi',
            'username' => 'Uji PJ Jadwal Revisi',
            'password' => 'rahasia123',
            'role' => 'Instruktur',
            'status_aktif' => true,
        ]);

        $penugasan = Penugasan::create([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $skkni = Skkni::create([
            'nomor_skkni' => 'KEP.777/JADWAL/2026',
            'tahun' => 2026,
            'tentang' => 'SKKNI Uji Jadwal',
            'masih_berlaku' => true,
            'id_kejuruan' => $pelatihan->id_kejuruan,
            'status' => 'berlaku',
            'created_by' => $this->superadmin()->id_user,
        ]);

        $unit = UnitKompetensi::create([
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'J.999000.001',
            'nama_uk' => 'Mengoperasikan Mesin Uji',
        ]);

        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_uk' => $unit->id_uk,
            'kelompok' => Kurikulum::KELOMPOK_UNIT_KOMPETENSI,
            'kode_materi' => $unit->kode_unit,
            'nama_materi' => $unit->nama_uk,
            'uraian_materi' => 'Uraian materi uji',
            'teori_jam' => 2,
            'praktek_jam' => 6,
            'total_jam' => 8,
            'id_instruktur' => $pj->id_user,
        ]);

        // Simpan jadwal pagi (JP 1-4) dan siang (JP 6-8) tanpa field metode.
        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->post(route('jadwals.store', $pelatihan), [
                'kurikulum_id' => $kurikulum->id_kurikulum,
                'instruktur_id' => $pj->id_user,
                'tanggal' => '2026-12-15',
                'jp_mulai' => 1,
                'jp_selesai' => 4,
                'ruangan' => 'Bengkel Pagi',
                'topik' => 'Penjelasan K3 dan kalibrasi mesin pagi',
            ])
            ->assertRedirect();

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->post(route('jadwals.store', $pelatihan), [
                'kurikulum_id' => $kurikulum->id_kurikulum,
                'instruktur_id' => $pj->id_user,
                'tanggal' => '2026-12-15',
                'jp_mulai' => 6,
                'jp_selesai' => 8,
                'ruangan' => 'Bengkel Siang',
                'topik' => 'Praktik pengoperasian mesin siang',
            ])
            ->assertRedirect();

        // Tab Jadwal: tampil Pagi, Siang, Unit Kompetensi; tidak ada Metode Sesi / Topik Bahasan & Materi.
        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Pagi')
            ->assertSee('Siang')
            ->assertSee('Mengoperasikan Mesin Uji')
            ->assertSee('Deskripsi / Uraian Laporan Mengajar')
            ->assertDontSee('Metode Sesi')
            ->assertDontSee('Topik Bahasan &amp; Materi', false);

        // Tab Laporan Mengajar: tampil Unit Kompetensi & Laporan Mengajar; tidak ada Hard Skill / Soft Skill / Status Komposisi.
        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'laporan']))
            ->assertOk()
            ->assertSee('Mengoperasikan Mesin Uji')
            ->assertSee('Penjelasan K3 dan kalibrasi mesin pagi')
            ->assertSee('Praktik pengoperasian mesin siang')
            ->assertDontSee('Status Komposisi')
            ->assertDontSee('Total JP Hard Skill')
            ->assertDontSee('Total JP Soft Skill');

        // PDF Laporan Mengajar: kolom ket selalu kosong.
        $pelatihan->load(['kejuruan', 'skkni', 'kasiPs', 'penanggungJawab', 'kurikulums', 'pembiayaans']);
        $jadwals = $pelatihan->jadwals()->with(['kurikulum.unitKompetensi.elemenKompetensis', 'instruktur'])->get();

        $method = new ReflectionMethod(JadwalController::class, 'buildLaporanMengajarWeeklyPages');
        $method->setAccessible(true);
        $pages = $method->invoke(app(JadwalController::class), $pelatihan, $jadwals);

        $hasNonEmptyKet = false;
        foreach ($pages as $page) {
            foreach ($page['rows'] as $row) {
                if (($row['ket'] ?? '') !== '') {
                    $hasNonEmptyKet = true;
                }
            }
        }

        $this->assertFalse($hasNonEmptyKet);
    }
}
