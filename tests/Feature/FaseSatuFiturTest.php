<?php

namespace Tests\Feature;

use App\Models\Kejuruan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penilaian;
use App\Models\Siswa;
use App\Models\Skkni;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaseSatuFiturTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    public function test_manajemen_dapat_membuka_skkni_all_dan_melihat_semua_status_secara_read_only(): void
    {
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $superadmin = User::where('role', 'Super Admin')->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();

        Skkni::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-ALL-BERLAKU',
            'tahun' => 2026,
            'tentang' => 'SKKNI Status Berlaku Uji',
            'masih_berlaku' => 'Berlaku',
            'status' => 'berlaku',
            'created_by' => $superadmin->id_user,
            'approved_by' => $superadmin->id_user,
        ]);

        Skkni::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-ALL-NONAKTIF',
            'tahun' => 2024,
            'tentang' => 'SKKNI Status Tidak Berlaku Uji',
            'masih_berlaku' => 'Tidak Berlaku',
            'status' => 'tidak berlaku',
            'created_by' => $superadmin->id_user,
            'approved_by' => $superadmin->id_user,
        ]);

        Skkni::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-ALL-DRAFT',
            'tahun' => 2025,
            'tentang' => 'SKKNI Status Draft Uji',
            'masih_berlaku' => 'Tidak Berlaku',
            'status' => 'draft',
            'created_by' => $superadmin->id_user,
        ]);

        $response = $this->actingAs($manajemen)->get(route('manajemen.skkni.all'));

        $response->assertOk()
            ->assertSee('SKKNI All')
            ->assertSee('SKKNI-ALL-BERLAKU')
            ->assertSee('SKKNI-ALL-NONAKTIF')
            ->assertSee('SKKNI-ALL-DRAFT')
            ->assertSee('SKKNI Status Berlaku Uji')
            ->assertSee('SKKNI Status Tidak Berlaku Uji')
            ->assertSee('SKKNI Status Draft Uji')
            ->assertDontSee('Tambah SKKNI')
            ->assertDontSee('Edit SKKNI')
            ->assertDontSee('Hapus');

        $this->actingAs($manajemen)
            ->get(route('manajemen.skkni.all', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('SKKNI-ALL-DRAFT')
            ->assertDontSee('SKKNI-ALL-BERLAKU')
            ->assertDontSee('SKKNI-ALL-NONAKTIF');

        $this->actingAs($manajemen)
            ->get(route('manajemen.skkni.all', ['search' => 'SKKNI-ALL-NONAKTIF']))
            ->assertOk()
            ->assertSee('SKKNI-ALL-NONAKTIF')
            ->assertDontSee('SKKNI-ALL-DRAFT');
    }

    public function test_role_instruktur_tidak_dapat_mengakses_skkni_all(): void
    {
        $instruktur = User::where('username', 'Dewi')->firstOrFail();

        $this->actingAs($instruktur)
            ->get(route('manajemen.skkni.all'))
            ->assertForbidden();
    }

    public function test_instruktur_berwenang_dapat_menyimpan_dan_memperbarui_penilaian_status_k_dan_bk(): void
    {
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = Pelatihan::firstOrFail();
        $kurikulum = Kurikulum::where('id_pelatihan', $pelatihan->id_pelatihan)->firstOrFail();

        $siswa = Siswa::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nomor_induk' => 'SISWA-KBK-'.uniqid(),
            'nama' => 'Siswa Uji K BK',
        ]);

        $this->actingAs($instruktur)
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee(route('pelatihans.units.show', [$pelatihan, $kurikulum]), false)
            ->assertSee('Penilaian Unit')
            ->assertDontSee('Beri Nilai Siswa');

        $this->actingAs($instruktur)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee($siswa->nama)
            ->assertSee($siswa->nomor_induk)
            ->assertSee('Belum Dinilai')
            ->assertDontSee('Nilai Teori')
            ->assertDontSee('Nilai Praktek')
            ->assertDontSee('Nilai Sikap');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
            'id_siswa' => $siswa->id_siswa,
            'status' => 'K',
            'catatan' => 'Kompeten seluruh unit.',
        ])->assertRedirect(route('pelatihans.units.show', [$pelatihan, $kurikulum]));

        $this->assertDatabaseHas('penilaian', [
            'id_siswa' => $siswa->id_siswa,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'predikat' => 'Kompeten',
        ]);

        $this->actingAs($instruktur)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee('K — Kompeten')
            ->assertDontSee('Nilai Teori')
            ->assertDontSee('Nilai Praktek')
            ->assertDontSee('Nilai Sikap');

        $this->actingAs($instruktur)
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee('K — Kompeten');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
            'id_siswa' => $siswa->id_siswa,
            'status' => 'BK',
            'catatan' => 'Perlu mengulang praktik.',
        ])->assertRedirect(route('pelatihans.units.show', [$pelatihan, $kurikulum]));

        $this->assertDatabaseHas('penilaian', [
            'id_siswa' => $siswa->id_siswa,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'predikat' => 'Belum Kompeten',
        ]);

        $this->actingAs($instruktur)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee('BK — Belum Kompeten');

        $this->assertSame(
            1,
            Penilaian::where('id_siswa', $siswa->id_siswa)
                ->where('id_kurikulum', $kurikulum->id_kurikulum)
                ->count()
        );
    }

    public function test_anti_idor_unit_milik_pelatihan_lain_mengembalikan_404(): void
    {
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = Pelatihan::firstOrFail();
        $kurikulum = Kurikulum::where('id_pelatihan', $pelatihan->id_pelatihan)->firstOrFail();
        $kejuruan = Kejuruan::firstOrFail();

        $pelatihanLain = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => 'PLT-IDOR-'.uniqid(),
            'nama_pelatihan' => 'Pelatihan IDOR Uji',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'berjalan',
        ]);

        $kurikulumLain = Kurikulum::create([
            'id_pelatihan' => $pelatihanLain->id_pelatihan,
            'kode_materi' => 'MAT-IDOR-01',
            'nama_materi' => 'Materi Pelatihan Lain',
            'teori_jam' => 2,
            'praktek_jam' => 2,
            'total_jam' => 4,
            'uraian_materi' => 'Uji isolasi pelatihan.',
        ]);

        $siswaLain = Siswa::create([
            'id_pelatihan' => $pelatihanLain->id_pelatihan,
            'nomor_induk' => 'SISWA-IDOR-'.uniqid(),
            'nama' => 'Siswa Pelatihan Lain',
        ]);

        $this->actingAs($instruktur)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulumLain]))
            ->assertNotFound();

        $this->actingAs($instruktur)
            ->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulumLain]), [
                'id_siswa' => $siswaLain->id_siswa,
                'status' => 'K',
            ])
            ->assertNotFound();

        $this->actingAs($instruktur)
            ->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
                'id_siswa' => $siswaLain->id_siswa,
                'status' => 'K',
            ])
            ->assertSessionHasErrors('id_siswa');

        $this->assertDatabaseMissing('penilaian', [
            'id_siswa' => $siswaLain->id_siswa,
        ]);
    }

    public function test_role_tidak_berwenang_dan_input_tidak_valid_ditolak_pada_penilaian_kompetensi(): void
    {
        $superadmin = User::where('role', 'Super Admin')->firstOrFail();
        $manajemen = User::where('role', 'Manajemen')->firstOrFail();
        $instruktur = User::where('username', 'Dewi')->firstOrFail();
        $pelatihan = Pelatihan::firstOrFail();
        $kurikulum = Kurikulum::where('id_pelatihan', $pelatihan->id_pelatihan)->firstOrFail();

        $siswa = Siswa::create([
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nomor_induk' => 'SISWA-GUARD-'.uniqid(),
            'nama' => 'Siswa Uji Guard',
        ]);

        $this->actingAs($manajemen)
            ->get(route('pelatihans.units.show', [$pelatihan, $kurikulum]))
            ->assertOk()
            ->assertSee('Mode Baca (Read-Only)')
            ->assertDontSee(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), false);

        $this->actingAs($superadmin)->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
            'id_siswa' => $siswa->id_siswa,
            'status' => 'K',
        ])->assertForbidden();

        $this->actingAs($manajemen)->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
            'id_siswa' => $siswa->id_siswa,
            'status' => 'K',
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($instruktur)->post(route('pelatihans.units.penilaians.store', [$pelatihan, $kurikulum]), [
            'id_siswa' => $siswa->id_siswa,
            'status' => 'INVALID',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseMissing('penilaian', [
            'id_siswa' => $siswa->id_siswa,
        ]);
    }
}
