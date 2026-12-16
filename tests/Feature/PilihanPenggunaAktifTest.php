<?php

namespace Tests\Feature;

use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PilihanPenggunaAktifTest extends TestCase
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

    private function ketuaDenganPenugasan(): User
    {
        return User::where('username', 'Dewi')->firstOrFail();
    }

    private function asKetua(User $ketua)
    {
        $penugasan = $ketua->penugasansAktif()
            ->where('sub_role', 'ketua_kejuruan')
            ->firstOrFail();

        return $this->actingAs($ketua)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id]);
    }

    private function asPj(User $pj, Pelatihan $pelatihan)
    {
        $penugasan = Penugasan::create([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        return $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id]);
    }

    private function buatUser(string $nama, string $role, bool $aktif): User
    {
        return User::create([
            'nama_lengkap' => $nama,
            'username' => $nama,
            'password' => 'rahasia123',
            'role' => $role,
            'status_aktif' => $aktif,
        ]);
    }

    public function test_pilihan_ketua_kejuruan_tidak_memuat_akun_nonaktif_dan_super_admin(): void
    {
        $aktif = $this->buatUser('Uji Instruktur Aktif Pilihan', 'Instruktur', true);
        $nonaktif = $this->buatUser('Uji Instruktur Nonaktif Pilihan', 'Instruktur', false);
        $superadmin = $this->buatUser('Uji Super Admin Pilihan', 'Super Admin', true);

        $response = $this->actingAs($this->superadmin())->get(route('kejuruans.index'));

        $response->assertOk()
            ->assertSee($aktif->nama_lengkap, false)
            ->assertDontSee($nonaktif->nama_lengkap, false)
            ->assertDontSee($superadmin->nama_lengkap, false);
    }

    public function test_pilihan_pengguna_pada_pelatihan_tidak_memuat_akun_nonaktif_dan_super_admin(): void
    {
        $aktif = $this->buatUser('Uji Instruktur Aktif Pilihan', 'Instruktur', true);
        $nonaktif = $this->buatUser('Uji Instruktur Nonaktif Pilihan', 'Instruktur', false);
        $superadmin = $this->buatUser('Uji Super Admin Pilihan', 'Super Admin', true);
        $ketua = $this->ketuaDenganPenugasan();
        $pelatihan = Pelatihan::firstOrFail();

        $this->asKetua($ketua)
            ->get(route('pelatihans.create'))
            ->assertOk()
            ->assertSee($aktif->nama_lengkap, false)
            ->assertDontSee($nonaktif->nama_lengkap, false)
            ->assertDontSee($superadmin->nama_lengkap, false);

        $this->flushSession();

        $this->asKetua($ketua)
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee($aktif->nama_lengkap, false)
            ->assertDontSee($nonaktif->nama_lengkap, false)
            ->assertDontSee($superadmin->nama_lengkap, false);
    }

    public function test_penugasan_dan_penunjukan_pj_menolak_akun_nonaktif_dan_super_admin(): void
    {
        $nonaktif = $this->buatUser('Uji Instruktur Nonaktif Pilihan', 'Instruktur', false);
        $superadmin = $this->buatUser('Uji Super Admin Pilihan', 'Super Admin', true);
        $ketua = $this->ketuaDenganPenugasan();
        $pj = $this->buatUser('Uji PJ Pilihan', 'Instruktur', true);
        $pelatihan = Pelatihan::firstOrFail();

        $this->asPj($pj, $pelatihan)
            ->post(route('penugasans.store', $pelatihan), [
                'user_id' => $nonaktif->id_user,
                'sub_role' => 'tim',
            ])
            ->assertSessionHasErrors('user_id');

        $this->flushSession();

        $this->asPj($pj, $pelatihan)
            ->post(route('penugasans.store', $pelatihan), [
                'user_id' => $superadmin->id_user,
                'sub_role' => 'tim',
            ])
            ->assertSessionHasErrors('user_id');

        $this->flushSession();

        $this->asKetua($ketua)
            ->post(route('pelatihans.assign-pj', $pelatihan), [
                'penanggung_jawab_id' => $nonaktif->id_user,
            ])
            ->assertSessionHasErrors('penanggung_jawab_id');

        $this->flushSession();

        $this->asKetua($ketua)
            ->post(route('pelatihans.assign-pj', $pelatihan), [
                'penanggung_jawab_id' => $superadmin->id_user,
            ])
            ->assertSessionHasErrors('penanggung_jawab_id');
    }

    public function test_identitas_pelatihan_menolak_pejabat_nonaktif_dan_super_admin(): void
    {
        $nonaktif = $this->buatUser('Uji Instruktur Nonaktif Pilihan', 'Instruktur', false);
        $superadmin = $this->buatUser('Uji Super Admin Pilihan', 'Super Admin', true);
        $pj = $this->buatUser('Uji PJ Identitas', 'Instruktur', true);
        $pelatihan = Pelatihan::firstOrFail();

        $this->asPj($pj, $pelatihan)
            ->put(route('pelatihans.update', $pelatihan), [
                'kejuruan_id' => $pelatihan->id_kejuruan,
                'nama_pelatihan' => $pelatihan->nama_pelatihan,
                'kepala_upt_id' => $nonaktif->id_user,
                'kepala_kasi_id' => $superadmin->id_user,
                'penanggung_jawab_id' => $nonaktif->id_user,
            ])
            ->assertSessionHasErrors([
                'kepala_upt_id',
                'kepala_kasi_id',
                'penanggung_jawab_id',
            ]);
    }

    public function test_instruktur_kurikulum_dan_jadwal_menolak_akun_nonaktif_dan_super_admin(): void
    {
        $nonaktif = $this->buatUser('Uji Instruktur Nonaktif Pilihan', 'Instruktur', false);
        $superadmin = $this->buatUser('Uji Super Admin Pilihan', 'Super Admin', true);
        $ketua = $this->ketuaDenganPenugasan();
        $pelatihan = Pelatihan::firstOrFail();

        $this->asKetua($ketua)
            ->post(route('kurikulums.store', $pelatihan), [
                'kelompok' => Kurikulum::KELOMPOK_NON_UNIT_KOMPETENSI,
                'kode_materi' => 'UJI-NONAKTIF',
                'nama_materi' => 'Materi Uji Nonaktif',
                'id_instruktur' => $nonaktif->id_user,
                'id_instruktur_2' => $superadmin->id_user,
            ])
            ->assertSessionHasErrors(['id_instruktur', 'id_instruktur_2']);

        $this->flushSession();

        $this->asKetua($ketua)
            ->post(route('jadwals.store', $pelatihan), [
                'instruktur_id' => $nonaktif->id_user,
                'tanggal' => '2026-12-10',
                'jp_mulai' => 1,
                'jp_selesai' => 2,
                'ruangan' => 'Lab Uji',
                'topik' => 'Sesi Uji Nonaktif',
                'metode' => 'Hard Skill',
            ])
            ->assertSessionHasErrors('instruktur_id');

        $this->flushSession();

        $this->asKetua($ketua)
            ->post(route('jadwals.store', $pelatihan), [
                'instruktur_id' => $superadmin->id_user,
                'tanggal' => '2026-12-11',
                'jp_mulai' => 1,
                'jp_selesai' => 2,
                'ruangan' => 'Lab Uji',
                'topik' => 'Sesi Uji Super Admin',
                'metode' => 'Hard Skill',
            ])
            ->assertSessionHasErrors('instruktur_id');
    }

    public function test_super_admin_tidak_dapat_mengaktifkan_mode_penugasan_dan_sub_role_label_kosong(): void
    {
        $superadmin = $this->buatUser('Uji Super Admin Mode', 'Super Admin', true);
        $pelatihan = Pelatihan::firstOrFail();

        $penugasan = Penugasan::create([
            'user_id' => $superadmin->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $this->assertNull($superadmin->fresh()->sub_role_label);

        $this->actingAs($superadmin)
            ->post(route('mode.activate'), ['assignment_id' => $penugasan->id])
            ->assertForbidden();
    }

    public function test_menonaktifkan_atau_mengubah_user_ke_super_admin_menonaktifkan_penugasan_aktif(): void
    {
        $instruktur = $this->buatUser('Uji Instruktur Penugasan', 'Instruktur', true);
        $pelatihan = Pelatihan::firstOrFail();

        $penugasan = Penugasan::create([
            'user_id' => $instruktur->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $this->superadmin()->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $this->actingAs($this->superadmin())
            ->put(route('users.toggle-status', $instruktur))
            ->assertRedirect(route('users.index'));

        $this->assertSame(Penugasan::STATUS_NONAKTIF, $penugasan->fresh()->status);

        // Aktifkan kembali user dan penugasan, lalu ubah role menjadi Super Admin.
        $instruktur->update(['status_aktif' => true]);
        $penugasan->update(['status' => Penugasan::STATUS_AKTIF]);

        $this->actingAs($this->superadmin())
            ->put(route('users.update', $instruktur), [
                'nama_lengkap' => $instruktur->nama_lengkap,
                'username' => $instruktur->username,
                'role' => 'Super Admin',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame(Penugasan::STATUS_NONAKTIF, $penugasan->fresh()->status);
    }
}
