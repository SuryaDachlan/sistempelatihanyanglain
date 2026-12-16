<?php

namespace Tests\Feature;

use App\Models\BarangPelatihan;
use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PelatihanTabRedirectTest extends TestCase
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

    private function asPj(Pelatihan $pelatihan)
    {
        $ongki = User::where('username', 'Ongki')->firstOrFail();
        $penugasan = Penugasan::firstOrCreate([
            'user_id' => $ongki->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
        ], [
            'ditunjuk_oleh' => $ongki->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        return $this->actingAs($ongki)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id]);
    }

    private function createTestPelatihan(string $kode): Pelatihan
    {
        $kejuruan = Kejuruan::firstOrFail();
        $dewi = User::where('username', 'Dewi')->firstOrFail();

        return Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => $kode,
            'nama_pelatihan' => 'Pelatihan Tab '.$kode,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'berjalan',
            'id_penanggung_jawab' => $dewi->id_user,
            'created_by' => $dewi->id_user,
        ]);
    }

    public function test_detail_pelatihan_menyinkronkan_url_tab_dan_hidden_input(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-VIEW');

        $this->asKetua()
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'barang']))
            ->assertOk()
            ->assertSee('window.history.replaceState', false)
            ->assertSee("searchParams.set('tab', value)", false)
            ->assertSee('name="tab" value="overview"', false)
            ->assertSee('name="tab" value="kurikulum"', false)
            ->assertSee('name="tab" value="jadwal"', false)
            ->assertSee('name="tab" value="barang"', false)
            ->assertSee('name="tab" value="siswa"', false)
            ->assertSee('name="redirect_context" value="pelatihan"', false);

        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kode_materi' => 'MAT-TAB-01',
            'nama_materi' => 'Materi Unit Tab',
            'teori_jam' => 2,
            'praktek_jam' => 4,
            'total_jam' => 6,
            'uraian_materi' => 'Uraian',
        ]);

        $this->asKetua()
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee('name="redirect_context" value="unit"', false);
    }

    public function test_tab_overview_update_identitas_assign_pj_dan_penugasan_tetap_di_tab_yang_sama(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-OVW');
        $ongki = User::where('username', 'Ongki')->firstOrFail();

        $this->asPj($pelatihan)
            ->put(route('pelatihans.update', $pelatihan), [
                'tab' => 'laporan',
                'kejuruan_id' => $pelatihan->id_kejuruan,
                'nama_pelatihan' => 'Pelatihan Tab Diperbarui',
                'penanggung_jawab_id' => $ongki->id_user,
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'laporan']));

        $this->asPj($pelatihan)
            ->put(route('pelatihans.update', $pelatihan), [
                'tab' => 'overview',
                'kejuruan_id' => $pelatihan->id_kejuruan,
                'nama_pelatihan' => '',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'overview']))
            ->assertSessionHasErrors('nama_pelatihan')
            ->assertSessionHasInput('kejuruan_id', $pelatihan->id_kejuruan);

        $this->asKetua()
            ->post(route('pelatihans.assign-pj', $pelatihan), [
                'tab' => 'overview',
                'penanggung_jawab_id' => $ongki->id_user,
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'overview']));

        $this->asKetua()
            ->post(route('pelatihans.assign-pj', $pelatihan), [
                'tab' => 'overview',
                'penanggung_jawab_id' => '',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'overview']))
            ->assertSessionHasErrors('penanggung_jawab_id');

        $this->asPj($pelatihan)
            ->post(route('penugasans.store', $pelatihan), [
                'tab' => 'overview',
                'user_id' => $ongki->id_user,
                'sub_role' => 'tim',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'overview']));

        $this->asPj($pelatihan)
            ->post(route('penugasans.store', $pelatihan), [
                'tab' => 'overview',
                'user_id' => '',
                'sub_role' => 'tim',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'overview']))
            ->assertSessionHasErrors('user_id');

        $penugasan = Penugasan::where('pelatihan_id', $pelatihan->id_pelatihan)
            ->where('user_id', $ongki->id_user)
            ->where('sub_role', 'tim')
            ->firstOrFail();

        $this->asPj($pelatihan)
            ->put(route('penugasans.toggle-status', $penugasan), [
                'tab' => 'overview',
            ])
            ->assertRedirect(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'overview']));
    }

    public function test_tab_kurikulum_store_update_destroy_dan_error_validasi_tetap_di_tab_kurikulum(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-KURI');
        $kurikulumUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'kurikulum']);

        $this->asKetua()
            ->post(route('kurikulums.store', $pelatihan), [
                'tab' => 'kurikulum',
                'kode_materi' => 'MAT-101',
                'nama_materi' => 'Materi Awal',
                'teori_jam' => 2,
                'praktek_jam' => 4,
            ])
            ->assertRedirect($kurikulumUrl);

        $this->asKetua()
            ->post(route('kurikulums.store', $pelatihan), [
                'tab' => 'kurikulum',
                'kode_materi' => '',
                'nama_materi' => 'Materi Gagal',
                'teori_jam' => 2,
                'praktek_jam' => 4,
            ])
            ->assertRedirect($kurikulumUrl)
            ->assertSessionHasErrors('kode_materi')
            ->assertSessionHasInput('nama_materi', 'Materi Gagal');

        $kurikulum = Kurikulum::where('id_pelatihan', $pelatihan->id_pelatihan)
            ->where('kode_materi', 'MAT-101')
            ->firstOrFail();

        $this->asKetua()
            ->put(route('kurikulums.update', $kurikulum), [
                'tab' => 'kurikulum',
                'kode_materi' => 'MAT-101',
                'nama_materi' => 'Materi Revisi',
                'teori_jam' => 3,
                'praktek_jam' => 5,
            ])
            ->assertRedirect($kurikulumUrl);

        $this->asKetua()
            ->put(route('kurikulums.update', $kurikulum), [
                'tab' => 'kurikulum',
                'kode_materi' => 'MAT-101',
                'nama_materi' => '',
                'teori_jam' => 3,
                'praktek_jam' => 5,
            ])
            ->assertRedirect($kurikulumUrl)
            ->assertSessionHasErrors('nama_materi');

        $this->asKetua()
            ->delete(route('kurikulums.destroy', $kurikulum), [
                'tab' => 'kurikulum',
            ])
            ->assertRedirect($kurikulumUrl);
    }

    public function test_tab_jadwal_store_update_destroy_dan_error_validasi_tetap_di_tab_jadwal(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-JDW');
        $jadwalUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'jadwal']);
        $dewi = User::where('username', 'Dewi')->firstOrFail();

        $this->asKetua()
            ->post(route('jadwals.store', $pelatihan), [
                'tab' => 'jadwal',
                'instruktur_id' => $dewi->id_user,
                'tanggal' => '2026-12-10',
                'jp_mulai' => 1,
                'jp_selesai' => 4,
                'ruangan' => 'Lab 01',
                'topik' => 'Sesi 1',
                'metode' => 'Hard Skill',
            ])
            ->assertRedirect($jadwalUrl)
            ->assertSessionHasNoErrors();

        $this->asKetua()
            ->post(route('jadwals.store', $pelatihan), [
                'tab' => 'jadwal',
                'instruktur_id' => $dewi->id_user,
                'tanggal' => '2026-12-10',
                'jp_mulai' => 2,
                'jp_selesai' => 3,
                'ruangan' => 'Lab 01',
                'topik' => 'Sesi Bentrok',
                'metode' => 'Soft Skill',
            ])
            ->assertRedirect($jadwalUrl)
            ->assertSessionHasErrors('jp_mulai')
            ->assertSessionHasInput('topik', 'Sesi Bentrok');

        $jadwal = JadwalPelajaran::where('id_pelatihan', $pelatihan->id_pelatihan)->firstOrFail();

        $this->asKetua()
            ->put(route('jadwals.update', $jadwal), [
                'tab' => 'jadwal',
                'instruktur_id' => $dewi->id_user,
                'tanggal' => '2026-12-10',
                'jp_mulai' => 1,
                'jp_selesai' => 5,
                'ruangan' => 'Lab 02',
                'topik' => 'Sesi 1 Revisi',
                'metode' => 'Soft Skill',
            ])
            ->assertRedirect($jadwalUrl)
            ->assertSessionHasNoErrors();

        $this->asKetua()
            ->put(route('jadwals.update', $jadwal), [
                'tab' => 'jadwal',
                'tanggal' => '2026-12-10',
                'jp_mulai' => 1,
                'jp_selesai' => 5,
                'ruangan' => '',
                'topik' => 'Sesi Tanpa Ruang',
                'metode' => 'Soft Skill',
            ])
            ->assertRedirect($jadwalUrl)
            ->assertSessionHasErrors('ruangan');

        $this->asKetua()
            ->delete(route('jadwals.destroy', $jadwal), [
                'tab' => 'jadwal',
            ])
            ->assertRedirect($jadwalUrl);
    }

    public function test_tab_barang_dan_halaman_unit_menjaga_redirect_konteks_masing_masing(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-BRG');
        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kode_materi' => 'MAT-BRG-01',
            'nama_materi' => 'Unit Barang',
            'teori_jam' => 2,
            'praktek_jam' => 4,
            'total_jam' => 6,
            'uraian_materi' => 'Uraian',
        ]);

        $barangTabUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'barang']);
        $unitPageUrl = route('pelatihans.units.show', [$pelatihan, $kurikulum]);

        $this->asKetua()
            ->post(route('barangs.store', $pelatihan), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'nama_barang' => 'Proyektor LCD',
                'kategori' => 'alat',
                'jumlah' => 2,
                'satuan' => 'Unit',
                'status' => 'diajukan',
            ])
            ->assertRedirect($barangTabUrl);

        $this->asKetua()
            ->post(route('barangs.store', $pelatihan), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'nama_barang' => '',
                'kategori' => 'alat',
                'jumlah' => 0,
                'satuan' => 'Unit',
                'status' => 'diajukan',
            ])
            ->assertRedirect($barangTabUrl)
            ->assertSessionHasErrors(['nama_barang', 'jumlah'])
            ->assertSessionHasInput('satuan', 'Unit');

        $barangPelatihan = BarangPelatihan::where('id_pelatihan', $pelatihan->id_pelatihan)
            ->where('nama_bahan_baku', 'Proyektor LCD')
            ->firstOrFail();

        $this->asKetua()
            ->put(route('barangs.update', $barangPelatihan), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'nama_barang' => 'Proyektor LCD Revisi',
                'kategori' => 'alat',
                'jumlah' => 3,
                'satuan' => 'Unit',
                'status' => 'tersedia',
            ])
            ->assertRedirect($barangTabUrl);

        $this->asKetua()
            ->put(route('barangs.update', $barangPelatihan), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'nama_barang' => '',
                'kategori' => 'alat',
                'jumlah' => 3,
                'satuan' => 'Unit',
                'status' => 'tersedia',
            ])
            ->assertRedirect($barangTabUrl)
            ->assertSessionHasErrors('nama_barang');

        $this->asKetua()
            ->delete(route('barangs.destroy', $barangPelatihan), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
            ])
            ->assertRedirect($barangTabUrl);

        $this->asKetua()
            ->post(route('barangs.store', $pelatihan), [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'redirect_context' => 'unit',
                'redirect_kurikulum_id' => $kurikulum->id_kurikulum,
                'nama_barang' => 'Kabel LAN Unit',
                'kategori' => 'bahan_habis_pakai',
                'jumlah' => 4,
                'satuan' => 'Roll',
                'status' => 'diajukan',
            ])
            ->assertRedirect($unitPageUrl);

        $this->asKetua()
            ->post(route('barangs.store', $pelatihan), [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'redirect_context' => 'unit',
                'redirect_kurikulum_id' => $kurikulum->id_kurikulum,
                'nama_barang' => '',
                'kategori' => 'bahan_habis_pakai',
                'jumlah' => 4,
                'satuan' => 'Roll',
                'status' => 'diajukan',
            ])
            ->assertRedirect($unitPageUrl)
            ->assertSessionHasErrors('nama_barang');

        $barangUnit = BarangPelatihan::where('id_pelatihan', $pelatihan->id_pelatihan)
            ->where('nama_bahan_baku', 'Kabel LAN Unit')
            ->firstOrFail();

        $this->asKetua()
            ->put(route('barangs.update', $barangUnit), [
                'tab' => 'barang',
                'redirect_context' => 'pelatihan',
                'nama_barang' => 'Kabel LAN Unit Diedit Dari Room',
                'kategori' => 'bahan_habis_pakai',
                'jumlah' => 5,
                'satuan' => 'Roll',
                'status' => 'diajukan',
            ])
            ->assertRedirect($barangTabUrl);

        $this->asKetua()
            ->put(route('barangs.update', $barangUnit), [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'redirect_context' => 'unit',
                'redirect_kurikulum_id' => $kurikulum->id_kurikulum,
                'nama_barang' => 'Kabel LAN Unit Diedit Dari Unit',
                'kategori' => 'bahan_habis_pakai',
                'jumlah' => 6,
                'satuan' => 'Roll',
                'status' => 'tersedia',
            ])
            ->assertRedirect($unitPageUrl);

        $this->asKetua()
            ->delete(route('barangs.destroy', $barangUnit), [
                'redirect_context' => 'unit',
                'redirect_kurikulum_id' => $kurikulum->id_kurikulum,
            ])
            ->assertRedirect($unitPageUrl);
    }

    public function test_tab_penilaian_siswa_dan_unit_penilaian_tetap_di_target_masing_masing(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-NILAI');
        $dewi = User::where('username', 'Dewi')->firstOrFail();
        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kode_materi' => 'MAT-NILAI-01',
            'nama_materi' => 'Unit Penilaian',
            'teori_jam' => 2,
            'praktek_jam' => 4,
            'total_jam' => 6,
            'uraian_materi' => 'Uraian',
        ]);

        JadwalPelajaran::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_instruktur' => $dewi->id_user,
            'tanggal' => '2026-12-12',
            'jp_mulai' => 1,
            'jp_selesai' => 2,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '09:30:00',
            'sesi_jp' => 2,
            'ruangan' => 'Lab 1',
            'topik' => 'Penilaian',
            'metode' => 'Praktik',
        ]);

        $siswaTabUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'siswa']);
        $unitPageUrl = route('pelatihans.units.show', [$pelatihan, $kurikulum]);

        $this->asKetua()
            ->post(route('siswas.store', $pelatihan), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => 'SIS-TAB-001',
                'nama' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'telepon' => '081234567890',
                'instansi_asal' => 'SMK Negeri 2',
            ])
            ->assertRedirect($siswaTabUrl)
            ->assertSessionHas('manage_siswa', true);

        $this->asKetua()
            ->post(route('siswas.store', $pelatihan), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => 'SIS-TAB-001',
                'nama' => 'Budi Duplikat',
            ])
            ->assertRedirect($siswaTabUrl)
            ->assertSessionHasErrors('nomor_induk')
            ->assertSessionHasInput('nama', 'Budi Duplikat')
            ->assertSessionHasInput('manage_siswa', '1');

        $siswa = Siswa::where('nomor_induk', 'SIS-TAB-001')->firstOrFail();

        $this->asKetua()
            ->put(route('siswas.update', $siswa), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => 'SIS-TAB-001',
                'nama' => 'Budi Santoso Revisi',
                'email' => 'budi.revisi@example.com',
                'telepon' => '081999888777',
                'instansi_asal' => 'SMK Negeri 5',
            ])
            ->assertRedirect($siswaTabUrl)
            ->assertSessionHas('manage_siswa', true);

        $this->asKetua()
            ->put(route('siswas.update', $siswa), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'nomor_induk' => 'SIS-TAB-001',
                'nama' => '',
            ])
            ->assertRedirect($siswaTabUrl)
            ->assertSessionHasErrors('nama')
            ->assertSessionHasInput('manage_siswa', '1');

        // Mode Ketua Kejuruan bersifat baca-saja; penilaian harus dilakukan
        // dari mode Instruktur (tanpa penugasan ketua aktif).
        $this->flushSession();

        $this->actingAs($dewi)
            ->post(route('penilaians.store', $siswa), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'kurikulum_id' => $kurikulum->id_kurikulum,
                'status_kompetensi' => 'K',
                'catatan' => 'Kompeten penuh',
            ])
            ->assertRedirect($siswaTabUrl);

        $this->actingAs($dewi)
            ->post(route('penilaians.store', $siswa), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
                'kurikulum_id' => $kurikulum->id_kurikulum,
                'status_kompetensi' => 'INVALID',
            ])
            ->assertRedirect($siswaTabUrl)
            ->assertSessionHasErrors('status_kompetensi');

        $this->actingAs($dewi)
            ->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
                'id_siswa' => $siswa->id_siswa,
                'status' => 'INVALID',
            ])
            ->assertRedirect($unitPageUrl)
            ->assertSessionHasErrors('status');

        $this->actingAs($dewi)
            ->post(route('pelatihans.units.penilaian-kuk.store', [$pelatihan, $kurikulum]), [
                'penilaian' => [],
            ])
            ->assertRedirect($unitPageUrl)
            ->assertSessionHasErrors('penilaian');

        $this->asKetua()
            ->delete(route('siswas.destroy', $siswa), [
                'tab' => 'siswa',
                'manage_siswa' => '1',
            ])
            ->assertRedirect($siswaTabUrl)
            ->assertSessionHas('manage_siswa', true);

        $this->asKetua()
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'penilaian']))
            ->assertOk()
            ->assertSee('KUK Nilai');
    }

    public function test_referer_tanpa_input_tab_tetap_mempertahankan_tab_atau_halaman_unit(): void
    {
        $pelatihan = $this->createTestPelatihan('PLT-TAB-REF');
        $kurikulum = Kurikulum::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kode_materi' => 'MAT-REF-01',
            'nama_materi' => 'Unit Referer',
            'teori_jam' => 2,
            'praktek_jam' => 2,
            'total_jam' => 4,
            'uraian_materi' => 'Uraian',
        ]);

        $barangTabUrl = route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'barang']);
        $unitPageUrl = route('pelatihans.units.show', [$pelatihan, $kurikulum]);

        $this->asKetua()
            ->from($barangTabUrl)
            ->post(route('barangs.store', $pelatihan), [
                'nama_barang' => 'Stabilizer',
                'kategori' => 'alat',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'status' => 'diajukan',
            ])
            ->assertRedirect($barangTabUrl);

        $this->asKetua()
            ->from($unitPageUrl)
            ->post(route('barangs.store', $pelatihan), [
                'id_kurikulum' => $kurikulum->id_kurikulum,
                'nama_barang' => '',
                'kategori' => 'alat',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'status' => 'diajukan',
            ])
            ->assertRedirect($unitPageUrl)
            ->assertSessionHasErrors('nama_barang');
    }
}
