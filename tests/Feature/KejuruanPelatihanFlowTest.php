<?php

namespace Tests\Feature;

use App\Models\Kejuruan;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KejuruanPelatihanFlowTest extends TestCase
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

    public function test_kartu_kejuruan_menampilkan_kepala_kejuruan_dan_menautkan_ke_pelatihan(): void
    {
        $kejuruan = Kejuruan::with('ketua')->firstOrFail();

        $response = $this->actingAs($this->superadmin())->get(route('kejuruans.index'));

        $response->assertOk()
            ->assertSee($kejuruan->nama_kejuruan)
            ->assertSee('Kepala Kejuruan')
            ->assertSee($kejuruan->ketua->nama_lengkap)
            ->assertSee(route('kejuruans.pelatihans.index', $kejuruan), false)
            ->assertSee('Lihat Pelatihan');

        // Kartu tidak lagi menampilkan hitungan Pelatihan & SKKNI.
        $response->assertDontSee('>Pelatihan</span>', false);
        $response->assertDontSee('>SKKNI</span>', false);
    }

    public function test_halaman_pelatihan_kejuruan_hanya_menampilkan_pelatihan_miliknya(): void
    {
        $admin = $this->superadmin();
        $kejuruan = Kejuruan::firstOrFail();

        $kejuruanLain = Kejuruan::create([
            'kode_kejuruan' => 'UJI-LAIN',
            'nama_kejuruan' => 'Kejuruan Lain Uji',
        ]);

        $pelatihanSendiri = Pelatihan::where('id_kejuruan', $kejuruan->id_kejuruan)->firstOrFail();

        $pelatihanLain = Pelatihan::create([
            'id_kejuruan' => $kejuruanLain->id_kejuruan,
            'kode_pelatihan' => 'PLT-UJI-LAIN',
            'nama_pelatihan' => 'Pelatihan Kejuruan Lain',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->get(route('kejuruans.pelatihans.index', $kejuruan));

        $response->assertOk()
            ->assertSee($kejuruan->nama_kejuruan)
            ->assertSee($pelatihanSendiri->nama_pelatihan)
            ->assertSee(route('pelatihans.show', $pelatihanSendiri), false)
            ->assertDontSee($pelatihanLain->nama_pelatihan);
    }

    public function test_detail_pelatihan_menampilkan_identitas_lengkap_dan_instruktur(): void
    {
        $admin = $this->superadmin();
        $pelatihan = Pelatihan::with(['kejuruan', 'jadwals.instruktur', 'penanggungJawab'])
            ->firstOrFail();

        $manajemen = User::where('role', 'Manajemen')->orderBy('id_user')->take(2)->get();
        $kepalaUpt = $manajemen[0];
        $kepalaPt = $manajemen[1] ?? $manajemen[0];

        $pelatihan->update([
            'id_kepala_upt' => $kepalaUpt->id_user,
            'id_kasi_ps' => $kepalaPt->id_user,
        ]);

        $instrukturJadwal = $pelatihan->jadwals->pluck('instruktur')->filter()->first();

        $response = $this->actingAs($admin)->get(route('pelatihans.show', $pelatihan));

        $response->assertOk()
            ->assertSee('Identitas Pelatihan')
            ->assertSee('#'.$pelatihan->id_pelatihan)
            ->assertSee($pelatihan->nama_pelatihan)
            ->assertSee($pelatihan->kejuruan->nama_kejuruan)
            ->assertSee('Kepala UPT')
            ->assertSee('Kepala KASI')
            ->assertSee($kepalaUpt->nama_lengkap)
            ->assertSee($kepalaPt->nama_lengkap);

        if ($instrukturJadwal !== null) {
            $response->assertSee($instrukturJadwal->nama_lengkap);
        }

        if ($pelatihan->penanggungJawab !== null) {
            $response->assertSee($pelatihan->penanggungJawab->nama_lengkap);
        }
    }

    public function test_modal_edit_identitas_hanya_memuat_field_yang_terlihat_di_kartu(): void
    {
        $pelatihan = Pelatihan::firstOrFail();
        $ketua = User::where('username', 'Dewi')->firstOrFail();
        $penugasan = $ketua->penugasansAktif()
            ->where('sub_role', 'ketua_kejuruan')
            ->firstOrFail();

        $response = $this->actingAs($ketua)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee($pelatihan->kode_pelatihan)
            ->assertSee('Nama Pelatihan')
            ->assertSee('Kejuruan')
            ->assertSee('Penanggung Jawab')
            ->assertSee('Kepala UPT')
            ->assertSee('Kepala KASI')
            ->assertSee('Instruktur');

        $response
            ->assertDontSee('name="kode_pelatihan"', false)
            ->assertDontSee('name="deskripsi"', false)
            ->assertDontSee('name="tanggal_mulai"', false)
            ->assertDontSee('name="tanggal_selesai"', false)
            ->assertDontSee('name="skkni_id"', false);

        $html = $response->getContent();
        $modalStart = strpos($html, 'Edit Identitas Pelatihan');
        if ($modalStart !== false) {
            $modalEnd = strpos($html, 'Simpan Perubahan', $modalStart);
            $this->assertNotFalse($modalEnd);
            $modalHtml = substr($html, $modalStart, $modalEnd - $modalStart);

            $this->assertStringNotContainsString('Kode Pelatihan', $modalHtml);
            $this->assertStringNotContainsString('Deskripsi', $modalHtml);
            $this->assertStringNotContainsString('Tanggal Mulai', $modalHtml);
            $this->assertStringNotContainsString('Tanggal Selesai', $modalHtml);
            $this->assertStringNotContainsString('SKKNI Rujukan', $modalHtml);
        }
    }

    public function test_modal_edit_identitas_mempertahankan_pejabat_yang_sedang_ditunjuk(): void
    {
        $pelatihan = Pelatihan::firstOrFail();
        $pejabat = User::where('role', 'Manajemen')->firstOrFail();
        $pj = User::where('username', 'Ongki')->firstOrFail();
        $penugasan = Penugasan::firstOrCreate([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
        ], [
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $pelatihan->update(['id_kepala_upt' => $pejabat->id_user]);

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSeeInOrder([
                'name="kepala_upt_id"',
                'value="'.$pejabat->id_user.'"',
                $pejabat->nama_lengkap.'</option>',
            ], false);
    }

    public function test_tombol_edit_identitas_tersedia_untuk_pj_dan_tidak_untuk_superadmin(): void
    {
        $pelatihan = Pelatihan::with('kejuruan')->firstOrFail();
        $pj = User::where('username', 'Ongki')->firstOrFail();
        $penugasan = Penugasan::firstOrCreate([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
        ], [
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        // Penanggung Jawab (PJ) adalah sub role, sehingga wewenangnya dipakai saat
        // mode penugasan aktif.
        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee('id="edit-identitas-button"', false)
            ->assertSee('Edit Identitas')
            ->assertSee('editIdentitasModal')
            ->assertDontSee('fa-arrow-left', false)
            ->assertDontSee('Pelatihan '.$pelatihan->kejuruan->nama_kejuruan);

        $this->flushSession();

        // Super Admin tidak lagi berwenang mengubah identitas pelatihan.
        $this->actingAs($this->superadmin())
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertDontSee('id="edit-identitas-button"', false)
            ->assertDontSee('Edit Identitas');
    }

    public function test_menu_workspace_pelatihan_sudah_dihapus_dari_sidebar(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Workspace Pelatihan');
    }

    public function test_dashboard_menampilkan_kartu_daftar_kejuruan_dan_skkni(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jumlah Kejuruan')
            ->assertSee('Jumlah SKKNI')
            ->assertSee('Jumlah Pengguna')
            ->assertSee('Distribusi Pengguna')
            ->assertSee('Daftar Kejuruan')
            ->assertSee('Daftar SKKNI')
            ->assertDontSee('Daftar Pelatihan')
            ->assertDontSee('Jadwal Pelatihan');
    }
}
