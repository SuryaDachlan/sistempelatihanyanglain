<?php

namespace Tests\Feature;

use App\Models\BarangPelatihan;
use App\Models\JadwalPelajaran;
use App\Models\Kejuruan;
use App\Models\Kurikulum;
use App\Models\Pelatihan;
use App\Models\Penilaian;
use App\Models\Penugasan;
use App\Models\Siswa;
use App\Models\Skkni;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferenceSchemaCrudTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Skema aplikasi memakai DDL MySQL (ENUM, RENAME TABLE, FOREIGN KEY).
        // Jalankan dengan DB_CONNECTION=mysql; jika tidak, lewati test ini.
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function superadmin(): User
    {
        return User::where('role', 'Super Admin')->firstOrFail();
    }

    private function ketua(): User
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

    private function instruktur(): User
    {
        return User::where('username', 'Dewi')->firstOrFail();
    }

    private function tim(): User
    {
        return User::where('username', 'Ongki')->firstOrFail();
    }

    private function manajemen(): User
    {
        return User::where('role', 'Manajemen')->firstOrFail();
    }

    /* ==================================================================
     | KEJURUAN
     * ================================================================== */
    public function test_superadmin_can_create_update_and_delete_kejuruan(): void
    {
        $admin = $this->superadmin();
        $ketua = $this->ketua();

        $this->actingAs($admin)->post(route('kejuruans.store'), [
            'kode_kejuruan' => 'CRUD-01',
            'nama_kejuruan' => 'Kejuruan CRUD',
            'deskripsi' => 'Dibuat oleh test.',
            'ketua_id' => $ketua->id_user,
        ])->assertRedirect(route('kejuruans.index'));

        $this->assertDatabaseHas('kejuruan', [
            'kode_kejuruan' => 'CRUD-01',
            'nama_kejuruan' => 'Kejuruan CRUD',
            'id_ketua_kejuruan' => $ketua->id_user,
        ]);

        $row = Kejuruan::where('kode_kejuruan', 'CRUD-01')->firstOrFail();

        $this->actingAs($admin)->put(route('kejuruans.update', $row), [
            'kode_kejuruan' => 'CRUD-01',
            'nama_kejuruan' => 'Kejuruan CRUD Diubah',
            'deskripsi' => 'Sudah diubah.',
            'ketua_id' => $ketua->id_user,
        ])->assertRedirect(route('kejuruans.index'));

        $this->assertDatabaseHas('kejuruan', [
            'id_kejuruan' => $row->id_kejuruan,
            'nama_kejuruan' => 'Kejuruan CRUD Diubah',
        ]);

        $this->actingAs($admin)
            ->delete(route('kejuruans.destroy', $row))
            ->assertRedirect(route('kejuruans.index'));

        $this->assertDatabaseMissing('kejuruan', ['id_kejuruan' => $row->id_kejuruan]);
    }

    public function test_non_superadmin_cannot_create_kejuruan(): void
    {
        $this->actingAs($this->manajemen())->post(route('kejuruans.store'), [
            'kode_kejuruan' => 'NOPE-01',
            'nama_kejuruan' => 'Tidak Boleh',
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('kejuruan', ['kode_kejuruan' => 'NOPE-01']);
    }

    /* ==================================================================
     | USER
     * ================================================================== */
    public function test_superadmin_can_create_update_and_toggle_user_status(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('users.store'), [
            'nama_lengkap' => 'Pengguna Uji',
            'password' => 'rahasia123',
            'role' => 'Instruktur',
            'kejuruan_id' => Kejuruan::first()->id_kejuruan,
            'telepon' => '0800000000',
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'nama_lengkap' => 'Pengguna Uji',
            'username' => 'Pengguna Uji',
            'role' => 'Instruktur',
            'status_aktif' => 1,
        ]);

        $user = User::where('username', 'Pengguna Uji')->firstOrFail();

        $this->actingAs($admin)->put(route('users.update', $user), [
            'nama_lengkap' => 'Pengguna Uji Diubah',
            'role' => 'Manajemen',
            'kejuruan_id' => $user->kejuruan_id,
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $user->id_user,
            'nama_lengkap' => 'Pengguna Uji Diubah',
            'username' => 'Pengguna Uji Diubah',
            'role' => 'Manajemen',
        ]);

        $this->actingAs($admin)->put(route('users.update', $user), [
            'nama_lengkap' => 'Pengguna Uji Diubah',
            'role' => 'Penanggung Jawab',
            'kejuruan_id' => $user->kejuruan_id,
            'is_active' => 1,
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id_user' => $user->id_user,
            'role' => 'Manajemen',
        ]);

        $this->actingAs($admin)
            ->put(route('users.toggle-status', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $user->id_user,
            'status_aktif' => 0,
        ]);

        $this->actingAs($admin)
            ->put(route('users.toggle-status', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $user->id_user,
            'status_aktif' => 1,
        ]);

        $this->assertModelExists($user);
    }

    public function test_filter_kelola_user_hanya_memakai_role_utama_dan_sub_role_tampilan_saja(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertViewHas('roleUtamaOptions', ['Super Admin', 'Instruktur', 'Manajemen'])
            ->assertDontSee('<th class="py-3 px-4">Sub Role</th>', false)
            ->assertSee('Sub role ditentukan dari penugasan', false);

        $ketua = $this->ketua();
        $pj = User::where('username', 'Ongki')->firstOrFail();
        $tim = $this->tim();
        $instruktur = $this->instruktur();

        $response = $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'Instruktur']))
            ->assertOk();

        foreach (User::all() as $user) {
            $nameCell = '<div class="font-bold text-slate-900 text-sm">'.$user->nama_lengkap.'</div>';
            $assertion = $user->role_utama === 'Instruktur' ? 'assertSee' : 'assertDontSee';
            $response->{$assertion}($nameCell, false);
        }

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'Ketua Kejuruan']))
            ->assertOk()
            ->assertSee('Surya Dachlan Pratama');

        foreach ([$ketua, $pj, $tim, $instruktur] as $user) {
            $this->assertContains($user->role_utama, User::ROLES_UTAMA);
        }

        $this->assertSame('Ketua Kejuruan, Tim', $ketua->sub_role_label);
        $this->assertSame('Penanggung Jawab, Tim', $pj->sub_role_label);

        // Membuka halaman tidak mengubah nilai role di database.
        foreach ([$ketua, $pj, $tim, $instruktur] as $user) {
            $this->assertDatabaseHas('users', [
                'id_user' => $user->id_user,
                'role' => $user->role,
            ]);
        }
    }

    public function test_edit_user_hanya_memiliki_role_utama_tiga_dan_sub_role_dari_penugasan(): void
    {
        $admin = $this->superadmin();
        $ketua = User::where('username', 'Dewi')->firstOrFail();
        $penugasan = $ketua->penugasansAktif()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('<option value="Super Admin"', false)
            ->assertSee('<option value="Instruktur"', false)
            ->assertSee('<option value="Manajemen"', false)
            ->assertDontSee('<option value="Ketua Kejuruan"', false)
            ->assertDontSee('<option value="Penanggung Jawab"', false)
            ->assertSee('Sub role ditentukan dari penugasan', false);

        $this->actingAs($admin)->put(route('users.update', $ketua), [
            'nama_lengkap' => $ketua->nama_lengkap,
            'role' => 'Instruktur',
            'kejuruan_id' => $ketua->kejuruan_id,
            'is_active' => 1,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $ketua->id_user,
            'role' => 'Instruktur',
        ]);
        $this->assertDatabaseHas('penugasan', [
            'id' => $penugasan->id,
            'user_id' => $ketua->id_user,
            'sub_role' => 'ketua_kejuruan',
            'status' => Penugasan::STATUS_AKTIF,
        ]);
        $this->assertSame('Ketua Kejuruan, Tim', $ketua->fresh()->sub_role_label);
    }

    public function test_kelola_user_hanya_menampilkan_akun_aktif_secara_default(): void
    {
        $admin = $this->superadmin();

        $nonaktif = User::create([
            'nama_lengkap' => 'Uji Nonaktif Tersembunyi',
            'username' => 'Uji Nonaktif Tersembunyi',
            'password' => 'rahasia123',
            'role' => 'Instruktur',
            'status_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('DEWI HAFIYYA, A, Md.')
            ->assertDontSee('Uji Nonaktif Tersembunyi');

        $this->actingAs($admin)
            ->get(route('users.index', ['status' => 'Nonaktif']))
            ->assertOk()
            ->assertSee('Uji Nonaktif Tersembunyi')
            ->assertDontSee('DEWI HAFIYYA, A, Md.');

        $this->assertDatabaseHas('users', [
            'id_user' => $nonaktif->id_user,
            'status_aktif' => 0,
        ]);
    }

    public function test_superadmin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->put(route('users.toggle-status', $admin))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id_user' => $admin->id_user,
            'status_aktif' => 1,
        ]);
    }

    public function test_nonaktif_user_tidak_bisa_login_dengan_username_nama_lengkapnya(): void
    {
        $user = User::create([
            'nama_lengkap' => 'Uji Nonaktif',
            'username' => 'Uji Nonaktif',
            'password' => 'rahasia123',
            'role' => 'Instruktur',
            'status_aktif' => false,
        ]);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_login_memakai_nama_lengkap_sebagai_username(): void
    {
        $user = User::create([
            'nama_lengkap' => 'Uji Aktif',
            'username' => 'Uji Aktif',
            'password' => 'rahasia123',
            'role' => 'Instruktur',
            'status_aktif' => true,
        ]);

        $this->post('/login', [
            'username' => 'Uji Aktif',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    /* ==================================================================
     | SKKNI + UNIT KOMPETENSI
     * ================================================================== */
    public function test_skkni_and_unit_kompetensi_crud(): void
    {
        $admin = $this->superadmin();
        $kejuruan = Kejuruan::firstOrFail();

        $this->actingAs($admin)->post(route('skknis.store'), [
            'kejuruan_id' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-CRUD-01',
            'judul' => 'SKKNI Uji CRUD',
            'tahun' => 2026,
            'deskripsi' => 'Deskripsi SKKNI uji.',
        ])->assertRedirect();

        $this->assertDatabaseHas('skkni', [
            'nomor_skkni' => 'SKKNI-CRUD-01',
            'tentang' => 'SKKNI Uji CRUD',
            'status' => 'berlaku',
            'approved_by' => $admin->id_user,
        ]);

        $skkni = Skkni::where('nomor_skkni', 'SKKNI-CRUD-01')->firstOrFail();

        $this->actingAs($admin)->post(route('skknis.units.store', $skkni), [
            'kode_unit' => 'UNIT-CRUD-01',
            'judul_unit' => 'Unit Uji CRUD',
            'jenis_standar' => 'SKKNI',
            'deskripsi' => 'Deskripsi unit uji.',
        ])->assertRedirect();

        $this->assertDatabaseHas('unit_kompetensi', [
            'id_skkni' => $skkni->id_skkni,
            'kode_unit' => 'UNIT-CRUD-01',
            'nama_uk' => 'Unit Uji CRUD',
        ]);

        $unit = UnitKompetensi::where('kode_unit', 'UNIT-CRUD-01')->firstOrFail();

        $this->actingAs($admin)->put(route('skknis.units.update', $unit), [
            'kode_unit' => 'UNIT-CRUD-01',
            'judul_unit' => 'Unit Uji Diubah',
            'jenis_standar' => 'SKKNI',
            'deskripsi' => 'Diubah.',
        ])->assertRedirect();

        $this->assertDatabaseHas('unit_kompetensi', [
            'id_uk' => $unit->id_uk,
            'nama_uk' => 'Unit Uji Diubah',
        ]);

        $this->actingAs($admin)->put(route('skknis.update', $skkni), [
            'kejuruan_id' => $kejuruan->id_kejuruan,
            'nomor_skkni' => 'SKKNI-CRUD-01',
            'judul' => 'SKKNI Uji Diubah',
            'tahun' => 2026,
            'status' => 'berlaku',
            'deskripsi' => 'Diubah.',
        ])->assertRedirect();

        $this->assertDatabaseHas('skkni', [
            'id_skkni' => $skkni->id_skkni,
            'tentang' => 'SKKNI Uji Diubah',
        ]);

        $this->actingAs($admin)
            ->delete(route('skknis.units.destroy', $unit))
            ->assertRedirect();

        $this->assertDatabaseMissing('unit_kompetensi', ['id_uk' => $unit->id_uk]);

        $this->actingAs($admin)
            ->delete(route('skknis.destroy', $skkni))
            ->assertRedirect(route('skknis.index'));

        $this->assertDatabaseMissing('skkni', ['id_skkni' => $skkni->id_skkni]);
    }

    public function test_instruktur_tidak_bisa_menambah_atau_mengedit_skkni(): void
    {
        $instruktur = $this->instruktur();
        $skkni = Skkni::firstOrFail();

        $this->actingAs($instruktur)->post(route('skknis.store'), [
            'kejuruan_id' => Kejuruan::first()->id_kejuruan,
            'nomor_skkni' => 'SKKNI-INSTR-01',
            'judul' => 'Draft Instruktur',
            'tahun' => 2026,
        ])->assertForbidden();

        $this->assertDatabaseMissing('skkni', ['nomor_skkni' => 'SKKNI-INSTR-01']);

        $this->actingAs($instruktur)->post(route('skknis.units.store', $skkni), [
            'kode_unit' => 'NOPE-UNIT',
            'judul_unit' => 'Tidak Boleh',
        ])->assertForbidden();

        $this->assertDatabaseMissing('unit_kompetensi', ['kode_unit' => 'NOPE-UNIT']);

        $this->actingAs($instruktur)->put(route('skknis.update', $skkni), [
            'kejuruan_id' => $skkni->id_kejuruan,
            'nomor_skkni' => $skkni->nomor_skkni,
            'judul' => 'Coba Edit',
            'tahun' => 2026,
            'status' => 'disetujui',
        ])->assertForbidden();
    }

    public function test_tombol_tambah_skkni_hanya_tampil_untuk_superadmin(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('skknis.index'))
            ->assertOk()
            ->assertSee('Tambah SKKNI')
            ->assertDontSee('Input SKKNI Baru');

        $this->actingAs($this->instruktur())
            ->get(route('skknis.index'))
            ->assertOk()
            ->assertDontSee('Tambah SKKNI');
    }

    /* ==================================================================
     | PELATIHAN + TIM
     * ================================================================== */
    public function test_pelatihan_crud(): void
    {
        $admin = $this->superadmin();
        $ketua = $this->ketua();
        $instruktur = $this->instruktur();
        $kejuruan = Kejuruan::firstOrFail();
        $pj = User::where('username', 'Ongki')->firstOrFail();
        $manajemen = $this->manajemen();
        $skkni = Skkni::firstOrFail();

        // Hanya Ketua Kejuruan yang boleh membuat pelatihan.
        $this->actingAs($admin)->get(route('pelatihans.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('pelatihans.store'), [
            'kejuruan_id' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => 'PLT-NOPE-ADMIN',
            'nama_pelatihan' => 'Tidak Boleh Dibuat Super Admin',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'draft',
        ])->assertForbidden();

        $this->assertDatabaseMissing('pelatihan', ['kode_pelatihan' => 'PLT-NOPE-ADMIN']);

        $this->asKetua($ketua)->get(route('pelatihans.create'))
            ->assertOk()
            ->assertSee('Tunjuk Penanggung Jawab Pelatihan');

        $this->asKetua($ketua)->post(route('pelatihans.store'), [
            'kejuruan_id' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => 'PLT-CRUD-01',
            'nama_pelatihan' => 'Pelatihan Uji CRUD',
            'deskripsi' => 'Pelatihan uji.',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'draft',
            'penanggung_jawab_id' => $pj->id_user,
        ])->assertRedirect();

        $this->assertDatabaseHas('pelatihan', [
            'nama_pelatihan' => 'Pelatihan Uji CRUD',
            'id_penanggung_jawab' => $pj->id_user,
            'created_by' => $ketua->id_user,
        ]);

        $pelatihan = Pelatihan::where('nama_pelatihan', 'Pelatihan Uji CRUD')->firstOrFail();

        // Super Admin hanya bisa melihat PJ, tidak boleh menunjuk/mengubahnya.
        $this->flushSession(); // Mode ketua tidak berlaku untuk admin.
        $this->actingAs($admin)->post(route('pelatihans.assign-pj', $pelatihan), [
            'penanggung_jawab_id' => $instruktur->id_user,
        ])->assertForbidden();

        $this->assertDatabaseHas('pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_penanggung_jawab' => $pj->id_user,
        ]);

        // Ketua Kejuruan berhak menunjuk PJ.
        $this->asKetua($ketua)->post(route('pelatihans.assign-pj', $pelatihan), [
            'penanggung_jawab_id' => $instruktur->id_user,
        ])->assertRedirect();

        $this->assertDatabaseHas('pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_penanggung_jawab' => $instruktur->id_user,
        ]);

        // Super Admin tidak berwenang mengubah identitas pelatihan.
        $this->flushSession();
        $this->actingAs($admin)->put(route('pelatihans.update', $pelatihan), [
            'kejuruan_id' => $kejuruan->id_kejuruan,
            'nama_pelatihan' => 'Pelatihan Uji Diubah Admin',
            'kepala_upt_id' => $manajemen->id_user,
            'kepala_kasi_id' => $manajemen->id_user,
            'penanggung_jawab_id' => $pj->id_user,
        ])->assertForbidden();

        $this->assertDatabaseHas('pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nama_pelatihan' => 'Pelatihan Uji CRUD',
            'id_penanggung_jawab' => $instruktur->id_user,
            'id_kepala_upt' => null,
            'id_kasi_ps' => null,
        ]);

        // PJ dapat mengubah field identitas (termasuk Kepala UPT & Kepala KASI).
        // Penunjukan PJ dan field di luar kartu identitas tetap diabaikan.
        $pjPenugasan = Penugasan::create([
            'user_id' => $instruktur->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $ketua->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $this->flushSession();
        $this->actingAs($instruktur)
            ->withSession([Penugasan::SESSION_KEY => $pjPenugasan->id])
            ->put(route('pelatihans.update', $pelatihan), [
                'kejuruan_id' => $kejuruan->id_kejuruan,
                'nama_pelatihan' => 'Pelatihan Uji Diubah',
                'penanggung_jawab_id' => $pj->id_user,
                'kepala_upt_id' => $manajemen->id_user,
                'kepala_kasi_id' => $manajemen->id_user,
                'tanggal_mulai' => '2030-01-01',
                'status' => 'selesai',
                'skkni_id' => $skkni->id_skkni,
            ])->assertRedirect();

        $this->assertDatabaseHas('pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nama_pelatihan' => 'Pelatihan Uji Diubah',
            'id_penanggung_jawab' => $instruktur->id_user,
            'id_kepala_upt' => $manajemen->id_user,
            'id_kasi_ps' => $manajemen->id_user,
            'kode_pelatihan' => 'PLT-CRUD-01',
            'deskripsi' => 'Pelatihan uji.',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'status' => 'draft',
            'id_skkni' => null,
        ]);

        // Tabel di luar ERD sudah dihapus dan tabel pembiayaan tersedia.
        $this->assertFalse(Schema::hasTable('pelatihan_tim'));
        $this->assertFalse(Schema::hasTable('matriks_jadwal'));
        $this->assertFalse(Schema::hasTable('target_jam_pelatihan'));
        $this->assertTrue(Schema::hasTable('pembiayaan'));

        $this->flushSession();
        $this->actingAs($admin)
            ->delete(route('pelatihans.destroy', $pelatihan))
            ->assertForbidden();

        $this->asKetua($ketua)
            ->delete(route('pelatihans.destroy', $pelatihan))
            ->assertRedirect(route('pelatihans.index'));

        $this->assertDatabaseMissing('pelatihan', ['id_pelatihan' => $pelatihan->id_pelatihan]);
    }

    /* ==================================================================
     | KURIKULUM + JADWAL + BARANG
     * ================================================================== */
    public function test_kurikulum_jadwal_dan_barang_crud(): void
    {
        $pengelola = User::where('username', 'Ongki')->firstOrFail();
        $pelatihan = Pelatihan::firstOrFail();
        $unit = UnitKompetensi::firstOrFail();
        $instruktur = $this->instruktur();
        $penugasan = Penugasan::where('user_id', $pengelola->id_user)
            ->where('sub_role', 'pj')
            ->where('pelatihan_id', $pelatihan->id_pelatihan)
            ->where('status', Penugasan::STATUS_AKTIF)
            ->firstOrFail();

        // Kurikulum
        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->post(route('kurikulums.store', $pelatihan), [
            'unit_kompetensi_id' => $unit->id_uk,
            'kode_materi' => 'MAT-CRUD',
            'nama_materi' => 'Materi Uji CRUD',
            'teori_jam' => 2,
            'praktek_jam' => 3,
            'pokok_bahasan' => 'Pokok bahasan uji.',
        ])->assertRedirect();

        $this->assertDatabaseHas('kurikulum', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'kode_materi' => 'MAT-CRUD',
            'nama_materi' => 'Materi Uji CRUD',
            'total_jam' => 5,
            'uraian_materi' => 'Pokok bahasan uji.',
        ]);

        $kurikulum = Kurikulum::where('kode_materi', 'MAT-CRUD')->firstOrFail();

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->put(route('kurikulums.update', $kurikulum), [
            'unit_kompetensi_id' => $unit->id_uk,
            'kode_materi' => 'MAT-CRUD',
            'nama_materi' => 'Materi Uji Diubah',
            'teori_jam' => 4,
            'praktek_jam' => 4,
            'pokok_bahasan' => 'Diubah.',
        ])->assertRedirect();

        $this->assertDatabaseHas('kurikulum', [
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'nama_materi' => 'Materi Uji Diubah',
            'total_jam' => 8,
        ]);

        // Jadwal
        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->post(route('jadwals.store', $pelatihan), [
            'kurikulum_id' => $kurikulum->id_kurikulum,
            'instruktur_id' => $instruktur->id_user,
            'tanggal' => '2026-12-05',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'ruangan' => 'Lab Uji',
            'topik' => 'Topik Uji',
            'metode' => 'Hard Skill',
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_pelatihan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_instruktur' => $instruktur->id_user,
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '12:00:00',
            'sesi_jp' => 4,
            'topik' => 'Topik Uji',
        ]);

        $jadwal = JadwalPelajaran::where('topik', 'Topik Uji')->firstOrFail();

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->put(route('jadwals.update', $jadwal), [
            'kurikulum_id' => $kurikulum->id_kurikulum,
            'instruktur_id' => $instruktur->id_user,
            'tanggal' => '2026-12-06',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'ruangan' => 'Lab Uji 2',
            'topik' => 'Topik Uji Diubah',
            'metode' => 'Hard Skill',
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_pelatihan', [
            'id_jadwal' => $jadwal->id_jadwal,
            'tanggal' => '2026-12-06',
            'topik' => 'Topik Uji Diubah',
            'sesi_jp' => 2,
        ]);

        // Barang / penggunaan bahan
        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->post(route('barangs.store', $pelatihan), [
            'nama_barang' => 'Barang Uji CRUD',
            'kategori' => 'alat',
            'jumlah' => 7,
            'satuan' => 'unit',
            'spesifikasi' => 'Spesifikasi uji',
            'status' => 'tersedia',
            'keterangan' => 'Keterangan uji',
        ])->assertRedirect();

        $this->assertDatabaseHas('penggunaan_bahan', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nama_bahan_baku' => 'Barang Uji CRUD',
            'jumlah_pakai' => 7,
        ]);

        $barang = BarangPelatihan::where('nama_bahan_baku', 'Barang Uji CRUD')->firstOrFail();

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->put(route('barangs.update', $barang), [
            'nama_barang' => 'Barang Uji Diubah',
            'kategori' => 'atk',
            'jumlah' => 9,
            'satuan' => 'buah',
            'spesifikasi' => 'Spesifikasi baru',
            'status' => 'disetujui',
            'keterangan' => 'Keterangan baru',
        ])->assertRedirect();

        $this->assertDatabaseHas('penggunaan_bahan', [
            'id_bahan' => $barang->id_bahan,
            'nama_bahan_baku' => 'Barang Uji Diubah',
            'jumlah_pakai' => 9,
        ]);

        // Hapus
        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->delete(route('barangs.destroy', $barang))->assertRedirect();
        $this->assertDatabaseMissing('penggunaan_bahan', ['id_bahan' => $barang->id_bahan]);

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->delete(route('jadwals.destroy', $jadwal))->assertRedirect();
        $this->assertDatabaseMissing('jadwal_pelatihan', ['id_jadwal' => $jadwal->id_jadwal]);

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->delete(route('kurikulums.destroy', $kurikulum))->assertRedirect();
        $this->assertDatabaseMissing('kurikulum', ['id_kurikulum' => $kurikulum->id_kurikulum]);
    }

    /* ==================================================================
     | SISWA + PENILAIAN
     * ================================================================== */
    public function test_siswa_dan_penilaian_crud(): void
    {
        $pengelola = User::where('username', 'Ongki')->firstOrFail();
        $instruktur = $this->instruktur();
        $pelatihan = Pelatihan::firstOrFail();
        $kurikulum = Kurikulum::firstOrFail();
        $penugasan = Penugasan::where('user_id', $pengelola->id_user)
            ->where('sub_role', 'pj')
            ->where('pelatihan_id', $pelatihan->id_pelatihan)
            ->where('status', Penugasan::STATUS_AKTIF)
            ->firstOrFail();

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->post(route('siswas.store', $pelatihan), [
            'nomor_induk' => 'SISWA-CRUD-01',
            'nama' => 'Siswa Uji CRUD',
            'email' => 'siswa.uji@example.com',
            'telepon' => '081234567890',
            'instansi_asal' => 'SMK Uji',
        ])->assertRedirect();

        $this->assertDatabaseHas('siswa', [
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'nomor_induk' => 'SISWA-CRUD-01',
            'nama' => 'Siswa Uji CRUD',
        ]);

        $siswa = Siswa::where('nomor_induk', 'SISWA-CRUD-01')->firstOrFail();

        // Berpindah user: mode PJ sebelumnya tidak boleh terbawa ke Instruktur.
        $this->flushSession();

        $this->actingAs($instruktur)->post(route('penilaians.store', $siswa), [
            'kurikulum_id' => $kurikulum->id_kurikulum,
            'status_kompetensi' => 'K',
            'catatan' => 'Catatan uji.',
        ])->assertRedirect();

        $this->assertDatabaseHas('penilaian', [
            'id_siswa' => $siswa->id_siswa,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'id_pelatihan' => $pelatihan->id_pelatihan,
            'predikat' => 'Kompeten',
            'nama_peserta' => 'Siswa Uji CRUD',
        ]);

        $this->actingAs($instruktur)->post(route('penilaians.store', $siswa), [
            'kurikulum_id' => $kurikulum->id_kurikulum,
            'status_kompetensi' => 'BK',
            'catatan' => 'Perlu pendalaman praktik.',
        ])->assertRedirect();

        $this->assertDatabaseHas('penilaian', [
            'id_siswa' => $siswa->id_siswa,
            'id_kurikulum' => $kurikulum->id_kurikulum,
            'predikat' => 'Belum Kompeten',
        ]);

        $this->actingAs($instruktur)
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee('BK — Belum Kompeten')
            ->assertDontSee('Nilai Teori')
            ->assertDontSee('Nilai Praktek')
            ->assertDontSee('Nilai Sikap');

        $this->assertSame(
            1,
            Penilaian::where('id_siswa', $siswa->id_siswa)
                ->where('id_kurikulum', $kurikulum->id_kurikulum)
                ->count()
        );

        $nilai = Penilaian::where('id_siswa', $siswa->id_siswa)->firstOrFail();

        $this->actingAs($pengelola)->withSession([Penugasan::SESSION_KEY => $penugasan->id])->delete(route('siswas.destroy', $siswa))->assertRedirect();
        $this->assertDatabaseMissing('siswa', ['id_siswa' => $siswa->id_siswa]);
        $this->assertDatabaseMissing('penilaian', ['id_nilai' => $nilai->id_nilai]);
    }

    /* ==================================================================
     | KONFIRMASI AKSI DI UI
     * ================================================================== */
    public function test_delete_forms_show_confirmation_prompt(): void
    {
        $admin = $this->superadmin();
        $deletePrompt = 'Apakah Anda yakin ingin menghapus data ini??';

        $pages = [
            route('kejuruans.index'),
            // Tombol hapus unit kembali ada di daftar unit halaman SKKNI.
            route('skknis.show', Skkni::firstOrFail()),
        ];

        foreach ($pages as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee($deletePrompt, false);
        }

        // User tidak dihapus; konfirmasinya untuk menonaktifkan akun.
        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Apakah Anda yakin ingin mengubah status akun ini?', false)
            ->assertDontSee($deletePrompt, false);

        // Hanya Ketua Kejuruan yang melihat tombol hapus di daftar pelatihan.
        $this->asKetua($this->ketua())
            ->get(route('pelatihans.index'))
            ->assertOk()
            ->assertSee($deletePrompt, false);

        // Label Penanggung Jawab tidak memberi wewenang operasional di mode normal.
        $pj = User::where('username', 'Ongki')->firstOrFail();
        $pelatihan = Pelatihan::firstOrFail();
        $penugasan = Penugasan::firstOrNew([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
        ]);
        $penugasan->ditunjuk_oleh = $this->ketua()->id_user;
        $penugasan->status = Penugasan::STATUS_AKTIF;
        $penugasan->save();

        $this->flushSession(); // Mode ketua tidak berlaku untuk PJ.
        // Tanpa penugasan aktif, label PJ (role Instruktur) tidak membuka
        // aksi operasional non-jadwal seperti kelola siswa.
        $this->actingAs($pj)
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertDontSee('Hapus Siswa', false);

        // Dengan penugasan aktif, PJ memperoleh kewenangan kelola siswa.
        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee('Hapus Siswa', false);
    }

    /* ==================================================================
     | SUPERADMIN TIDAK MENGELOLA MODUL PELATIHAN
     * ================================================================== */
    public function test_superadmin_tidak_bisa_mengelola_modul_pelatihan(): void
    {
        $admin = $this->superadmin();
        $pelatihan = Pelatihan::firstOrFail();
        $siswa = Siswa::firstOrFail();
        $kurikulum = Kurikulum::firstOrFail();
        $unit = UnitKompetensi::firstOrFail();

        $this->actingAs($admin)->post(route('kurikulums.store', $pelatihan), [
            'unit_kompetensi_id' => $unit->id_uk,
            'kode_materi' => 'NOPE-MAT',
            'nama_materi' => 'Tidak Boleh',
            'teori_jam' => 1,
            'praktek_jam' => 1,
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('jadwals.store', $pelatihan), [
            'tanggal' => '2026-12-10',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'ruangan' => 'Ruang Nope',
            'topik' => 'Tidak Boleh',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('barangs.store', $pelatihan), [
            'nama_barang' => 'Barang Nope',
            'kategori' => 'atk',
            'jumlah' => 1,
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('siswas.store', $pelatihan), [
            'nomor_induk' => 'NOPE-SISWA',
            'nama' => 'Tidak Boleh',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('pelatihans.update', $pelatihan), [
            'kejuruan_id' => $pelatihan->id_kejuruan,
            'nama_pelatihan' => 'Identitas Tidak Boleh',
            'penanggung_jawab_id' => $pelatihan->id_penanggung_jawab,
        ])->assertForbidden();

        $this->actingAs($admin)->delete(route('siswas.destroy', $siswa))->assertForbidden();

        $this->actingAs($admin)->post(route('penilaians.store', $siswa), [
            'kurikulum_id' => $kurikulum->id_kurikulum,
            'status_kompetensi' => 'K',
        ])->assertForbidden();

        $this->assertDatabaseMissing('siswa', ['nomor_induk' => 'NOPE-SISWA']);

        $this->actingAs($admin)->get(route('pelatihans.show', $pelatihan))
            ->assertOk()
            ->assertSee('Kurikulum Pelatihan Berbasis Kompetensi')
            ->assertSee('Daftar Penilaian Siswa')
            ->assertDontSee('Tambah Item Kurikulum')
            ->assertDontSee('Tambah Jadwal Sesi')
            ->assertDontSee('id="edit-identitas-button"', false);
    }

    /* ==================================================================
     | AKSES MANAJEMEN (VIEW ONLY)
     * ================================================================== */
    public function test_manajemen_cannot_modify_data(): void
    {
        $manajemen = $this->manajemen();
        $pelatihan = Pelatihan::firstOrFail();

        $this->actingAs($manajemen)->post(route('siswas.store', $pelatihan), [
            'nomor_induk' => 'NOPE-SISWA',
            'nama' => 'Tidak Boleh',
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('siswa', ['nomor_induk' => 'NOPE-SISWA']);

        $this->actingAs($manajemen)->get(route('dashboard'))->assertOk();
    }

    /* ==================================================================
     | SMOKE TEST: SEMUA ROLE DAPAT MEMBUKA HALAMAN UTAMA
     * ================================================================== */
    public function test_all_roles_can_open_main_pages(): void
    {
        $pelatihan = Pelatihan::firstOrFail();

        $pages = [
            route('dashboard'),
            route('kejuruans.index'),
            route('skknis.index'),
            route('skknis.show', Skkni::firstOrFail()),
            route('pelatihans.index'),
            route('pelatihans.show', $pelatihan),
        ];

        foreach (User::all() as $user) {
            foreach ($pages as $url) {
                $this->actingAs($user)
                    ->get($url)
                    ->assertOk();
            }
        }
    }

    /* ==================================================================
     | LOGIN SETIAP AKUN DEMO
     * ================================================================== */
    public function test_each_demo_account_can_login_with_password(): void
    {
        $usernames = [
            'Super Admin',
            'Dewi',
            'Ongki',
            'Aryo',
            'Satya',
            'Surya',
            'Isman',
            'Yudo',
        ];

        foreach ($usernames as $username) {
            $user = User::where('username', $username)->firstOrFail();
            $expectedRoleUtama = $user->role_utama;

            $user->update(['password' => 'password']);

            auth()->logout();
            $this->flushSession();

            $this->post('/login', [
                'username' => $user->username,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticated();
            $this->assertSame($expectedRoleUtama, auth()->user()->role_utama);

            auth()->logout();
            $this->flushSession();

            $this->post('/login', [
                'username' => $user->nama_lengkap,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticated();
        }
    }

    public function test_login_menolak_email_sebagai_username(): void
    {
        auth()->logout();
        $this->flushSession();

        $this->post('/login', [
            'username' => 'dewi@simpel.test',
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }
}
