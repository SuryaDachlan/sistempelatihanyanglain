<?php

namespace Tests\Feature;

use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PjWewenangDanSkkniKurikulumTest extends TestCase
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

    private function buatUser(string $nama, string $role): User
    {
        return User::create([
            'nama_lengkap' => $nama,
            'username' => $nama,
            'password' => 'rahasia123',
            'role' => $role,
            'status_aktif' => true,
        ]);
    }

    private function asPenugasan(User $user, Penugasan $penugasan)
    {
        return $this->actingAs($user)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id]);
    }

    public function test_pj_dapat_mengubah_identitas_kepala_upt_kasi_dan_menunjuk_tim_sedangkan_kajur_ditolak(): void
    {
        $pelatihan = Pelatihan::firstOrFail();
        $kajur = $this->buatUser('Uji Kajur Non Identitas', 'Instruktur');
        $pj = $this->buatUser('Uji PJ Pelatihan', 'Instruktur');
        $tim = $this->buatUser('Uji Anggota Tim', 'Instruktur');
        $manajemen = $this->buatUser('Uji Pejabat Manajemen', 'Manajemen');

        $kajurPenugasan = Penugasan::create([
            'user_id' => $kajur->id_user,
            'sub_role' => 'ketua_kejuruan',
            'pelatihan_id' => null,
            'kejuruan_id' => $pelatihan->id_kejuruan,
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $pjPenugasan = Penugasan::create([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $kajur->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        // Ketua Kejuruan tidak lagi berwenang mengedit identitas atau menunjuk tim.
        $this->asPenugasan($kajur, $kajurPenugasan)
            ->put(route('pelatihans.update', $pelatihan), [
                'kejuruan_id' => $pelatihan->id_kejuruan,
                'nama_pelatihan' => $pelatihan->nama_pelatihan,
                'kepala_upt_id' => $manajemen->id_user,
                'kepala_kasi_id' => $manajemen->id_user,
            ])
            ->assertForbidden();

        $this->flushSession();

        $this->asPenugasan($kajur, $kajurPenugasan)
            ->post(route('penugasans.store', $pelatihan), [
                'user_id' => $tim->id_user,
                'sub_role' => 'tim',
            ])
            ->assertForbidden();

        $this->flushSession();

        // PJ dapat mengisi Kepala UPT, Kepala KASI, dan menunjuk Tim.
        $this->asPenugasan($pj, $pjPenugasan)
            ->put(route('pelatihans.update', $pelatihan), [
                'kejuruan_id' => $pelatihan->id_kejuruan,
                'nama_pelatihan' => 'Pelatihan Diperbarui PJ',
                'kepala_upt_id' => $manajemen->id_user,
                'kepala_kasi_id' => $manajemen->id_user,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nama_pelatihan' => 'Pelatihan Diperbarui PJ',
            'id_kepala_upt' => $manajemen->id_user,
            'id_kasi_ps' => $manajemen->id_user,
        ]);

        $this->flushSession();

        $this->asPenugasan($pj, $pjPenugasan)
            ->post(route('penugasans.store', $pelatihan), [
                'user_id' => $tim->id_user,
                'sub_role' => 'tim',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penugasan', [
            'user_id' => $tim->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'status' => Penugasan::STATUS_AKTIF,
        ]);
    }

    public function test_skkni_terdaftar_terbaca_di_pilihan_add_kurikulum_meski_pelatihan_belum_tertaut_skkni(): void
    {
        $pelatihan = Pelatihan::firstOrFail();
        $pelatihan->update(['id_skkni' => null]);

        $pj = $this->buatUser('Uji PJ Kurikulum', 'Instruktur');
        $pjPenugasan = Penugasan::create([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $skkni = Skkni::create([
            'nomor_skkni' => 'KEP.999/TEST/2026',
            'tahun' => 2026,
            'tentang' => 'SKKNI Uji Kurikulum',
            'masih_berlaku' => true,
            'id_kejuruan' => $pelatihan->id_kejuruan,
            'status' => 'berlaku',
            'created_by' => $this->superadmin()->id_user,
        ]);

        $unit = UnitKompetensi::create([
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'UJI.SKKNI.001',
            'nama_uk' => 'Unit Kompetensi Terdaftar Uji',
        ]);

        $this->asPenugasan($pj, $pjPenugasan)
            ->get(route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => 'kurikulum']))
            ->assertOk()
            ->assertSee($unit->kode_unit.' - '.$unit->nama_uk, false);
    }
}
