<?php

namespace Tests\Feature;

use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaseDuaJadwalDanLaporanTest extends TestCase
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

    public function test_slot_jp_dikonversi_otomatis_server_dan_menolak_manipulasi_inspect_atau_tabrakan(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-SLOT-01');

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'instruktur_id' => $instruktur->id_user,
            'tanggal' => '2026-12-20',
            'jp_mulai' => 1,
            'jp_selesai' => 5,
            'jam_mulai' => '01:00',
            'jam_selesai' => '23:00',
            'durasi_menit' => 999,
            'ruangan' => 'Lab Komputer 01',
            'topik' => 'Sesi Pagi Sebelum ISOMA',
            'metode' => 'Hard Skill',
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'topik' => 'Sesi Pagi Sebelum ISOMA',
            'jp_mulai' => 1,
            'jp_selesai' => 5,
            'jumlah_jp' => 5,
            'durasi_menit' => 225,
            'sesi_jp' => 5,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '11:45:00',
            'metode' => 'Hard Skill',
        ]);

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'instruktur_id' => $instruktur->id_user,
            'tanggal' => '2026-12-21',
            'jp_mulai' => 4,
            'jp_selesai' => 7,
            'ruangan' => 'Lab Komputer 02',
            'topik' => 'Sesi Lintas ISOMA',
            'metode' => 'Hard Skill',
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'topik' => 'Sesi Lintas ISOMA',
            'jp_mulai' => 4,
            'jp_selesai' => 7,
            'jumlah_jp' => 4,
            'durasi_menit' => 180,
            'waktu_mulai' => '10:15:00',
            'waktu_selesai' => '14:15:00',
        ]);

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'tanggal' => '2026-12-22',
            'jp_mulai' => 11,
            'jp_selesai' => 12,
            'ruangan' => 'Lab 01',
            'topik' => 'Slot Ilegal',
            'metode' => 'Hard Skill',
        ])->assertSessionHasErrors(['jp_mulai', 'jp_selesai']);

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'tanggal' => '2026-12-22',
            'jp_mulai' => 6,
            'jp_selesai' => 3,
            'ruangan' => 'Lab 01',
            'topik' => 'Slot Terbalik',
            'metode' => 'Hard Skill',
        ])->assertSessionHasErrors(['jp_selesai']);

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'tanggal' => '2026-12-20',
            'jp_mulai' => 4,
            'jp_selesai' => 6,
            'ruangan' => 'Lab 01',
            'topik' => 'Slot Tabrakan',
            'metode' => 'Hard Skill',
        ])->assertSessionHasErrors(['jp_mulai']);

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'tanggal' => '2026-12-23',
            'jp_mulai' => 1,
            'jp_selesai' => 2,
            'ruangan' => 'Lab 01',
            'topik' => 'Metode Ilegal',
            'metode' => 'Teori',
        ])->assertSessionHasErrors(['metode']);

        $this->assertDatabaseMissing('jadwal_pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'topik' => 'Slot Tabrakan',
        ]);
    }

    public function test_metode_soft_skill_dan_laporan_mengajar_menghitung_kuota_harian_8_hard_2_soft(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-LAPORAN-01');

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'instruktur_id' => $instruktur->id_user,
            'tanggal' => '2026-12-25',
            'jp_mulai' => 1,
            'jp_selesai' => 8,
            'ruangan' => 'Bengkel Utama',
            'topik' => 'Praktikum Utama Hard Skill',
            'metode' => 'Hard Skill',
        ])->assertRedirect();

        $this->asKetua()->post(route('jadwals.store', $pelatihan), [
            'instruktur_id' => $instruktur->id_user,
            'tanggal' => '2026-12-25',
            'jp_mulai' => 9,
            'jp_selesai' => 10,
            'ruangan' => 'Ruang Diskusi',
            'topik' => 'Etika Profesi & Kerja Tim',
            'metode' => 'Soft Skill',
        ])->assertRedirect();

        $response = $this->asKetua()->get(route('pelatihans.show', [
            'pelatihan' => $pelatihan,
            'tab' => 'laporan',
        ]));

        $response->assertOk()
            ->assertSee('Laporan Kegiatan Mengajar Harian')
            ->assertSee('Unit Kompetensi')
            ->assertSee('Laporan Mengajar / Uraian Materi')
            ->assertSee('10 / 10 JP')
            ->assertSee('450 / 450 menit')
            ->assertSee('Praktikum Utama Hard Skill')
            ->assertSee('Etika Profesi & Kerja Tim', false)
            ->assertDontSee('Status Komposisi');
    }

    public function test_export_jadwal_csv_mengikuti_scope_pelatihan_dan_mencegah_formula_injection(): void
    {
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihanA = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-CSV-A');
        $pelatihanB = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-CSV-B');

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihanA->id_pelatihan,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-28',
            'jp_mulai' => 1,
            'jp_selesai' => 2,
            'jumlah_jp' => 2,
            'durasi_menit' => 90,
            'sesi_jp' => 2,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '09:30:00',
            'ruangan' => 'Lab A',
            'topik' => '=CMD|calc',
            'metode' => 'Soft Skill',
        ]);

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihanB->id_pelatihan,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-28',
            'jp_mulai' => 3,
            'jp_selesai' => 4,
            'jumlah_jp' => 2,
            'durasi_menit' => 90,
            'sesi_jp' => 2,
            'waktu_mulai' => '09:30:00',
            'waktu_selesai' => '11:00:00',
            'ruangan' => 'Lab B',
            'topik' => 'Materi Rahasia Pelatihan B',
            'metode' => 'Hard Skill',
        ]);

        $response = $this->asKetua()->get(route('pelatihans.jadwals.export-csv', $pelatihanA));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Slot JP', $csv);
        $this->assertStringContainsString('JP 1 - JP 2', $csv);
        $this->assertStringContainsString("'=CMD|calc", $csv);
        $this->assertStringContainsString('Soft Skill', $csv);
        $this->assertStringNotContainsString('Materi Rahasia Pelatihan B', $csv);
    }

    public function test_manajemen_dapat_melihat_laporan_dan_export_csv_namun_diblokir_saat_menulis_jadwal(): void
    {
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-RO-CSV');

        $jadwal = JadwalPelajaran::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-29',
            'jp_mulai' => 1,
            'jp_selesai' => 2,
            'jumlah_jp' => 2,
            'durasi_menit' => 90,
            'sesi_jp' => 2,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '09:30:00',
            'ruangan' => 'Lab RO',
            'topik' => 'Materi Read Only',
            'metode' => 'Hard Skill',
        ]);

        $this->actingAs($manajemen)
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'laporan']))
            ->assertOk()
            ->assertSee('Laporan Kegiatan Mengajar Harian')
            ->assertSee('Export Jadwal CSV');

        $this->actingAs($manajemen)
            ->get(route('pelatihans.jadwals.export-csv', $pelatihan))
            ->assertOk();

        $this->actingAs($manajemen)->post(route('jadwals.store', $pelatihan), [
            'tanggal' => '2026-12-30',
            'jp_mulai' => 1,
            'jp_selesai' => 2,
            'ruangan' => 'Lab Blokir',
            'topik' => 'Jadwal Ilegal Manajemen',
            'metode' => 'Hard Skill',
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('jadwal_pelatihan', [
            'topik' => 'Jadwal Ilegal Manajemen',
        ]);

        $this->actingAs($manajemen)
            ->delete(route('jadwals.destroy', $jadwal))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('jadwal_pelatihan', [
            'id_jadwal' => $jadwal->id_jadwal,
        ]);
    }

    public function test_export_jadwal_pdf_menghasilkan_pdf_valid_dan_dapat_diakses_manajemen_read_only(): void
    {
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-PDF-01');

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-21',
            'jp_mulai' => 1,
            'jp_selesai' => 8,
            'jumlah_jp' => 8,
            'durasi_menit' => 360,
            'sesi_jp' => 8,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '15:00:00',
            'ruangan' => 'Lab PDF',
            'topik' => 'Materi Lintas ISOMA PDF',
            'metode' => 'Hard Skill',
        ]);

        $this->asKetua()
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'jadwal']))
            ->assertOk()
            ->assertSee('Download PDF');

        $ketuaResponse = $this->asKetua()->get(route('pelatihans.jadwals.export-pdf', $pelatihan));
        $ketuaResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ketuaResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $ketuaResponse->getContent());

        $this->flushSession();

        $manajemenResponse = $this->actingAs($manajemen)->get(route('pelatihans.jadwals.export-pdf', $pelatihan));
        $manajemenResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $manajemenResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $manajemenResponse->getContent());
    }

    public function test_export_laporan_mengajar_dan_matrik_pdf_valid_serta_dapat_diakses_manajemen_read_only(): void
    {
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = $this->createTestPelatihan($kejuruan, $instruktur, 'PLT-PDF-LM-01');

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-21',
            'jp_mulai' => 1,
            'jp_selesai' => 8,
            'jumlah_jp' => 8,
            'durasi_menit' => 360,
            'sesi_jp' => 8,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '15:00:00',
            'ruangan' => 'Lab PDF',
            'topik' => 'Praktikum Inti Hard Skill',
            'metode' => 'Hard Skill',
        ]);

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_instruktur' => $instruktur->id_user,
            'tanggal' => '2026-12-21',
            'jp_mulai' => 9,
            'jp_selesai' => 10,
            'jumlah_jp' => 2,
            'durasi_menit' => 90,
            'sesi_jp' => 2,
            'waktu_mulai' => '15:00:00',
            'waktu_selesai' => '16:30:00',
            'ruangan' => 'Ruang Soft Skill',
            'topik' => 'Komunikasi Efektif',
            'metode' => 'Soft Skill',
        ]);

        $this->asKetua()
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'laporan']))
            ->assertOk()
            ->assertSee('Download PDF Laporan Mengajar')
            ->assertSee('Download PDF Matrik');

        $laporanKetua = $this->asKetua()->get(route('pelatihans.laporan-mengajar.export-pdf', $pelatihan));
        $laporanKetua->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $laporanKetua->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $laporanKetua->getContent());

        $matrikKetua = $this->asKetua()->get(route('pelatihans.matrik.export-pdf', $pelatihan));
        $matrikKetua->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $matrikKetua->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $matrikKetua->getContent());

        $this->flushSession();

        $laporanManajemen = $this->actingAs($manajemen)->get(route('pelatihans.laporan-mengajar.export-pdf', $pelatihan));
        $laporanManajemen->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $laporanManajemen->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $laporanManajemen->getContent());

        $matrikManajemen = $this->actingAs($manajemen)->get(route('pelatihans.matrik.export-pdf', $pelatihan));
        $matrikManajemen->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $matrikManajemen->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $matrikManajemen->getContent());
    }
}
