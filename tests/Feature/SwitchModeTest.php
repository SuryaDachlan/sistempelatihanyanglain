<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kejuruan;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SwitchModeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji integrasi ini membutuhkan koneksi MySQL (set DB_CONNECTION=mysql).');
        }
    }

    private function userByUsername(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function asKetua(User $ketua)
    {
        $penugasan = $ketua->penugasansAktif()
            ->where('sub_role', 'ketua_kejuruan')
            ->firstOrFail();

        return $this->actingAs($ketua)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id]);
    }

    private function penugasan(User $user, string $subRole, ?Pelatihan $pelatihan, ?Kejuruan $kejuruan): Penugasan
    {
        $penunjuk = $this->userByUsername('Dewi');

        return Penugasan::create([
            'user_id' => $user->id_user,
            'sub_role' => $subRole,
            'pelatihan_id' => $pelatihan?->id_pelatihan,
            'kejuruan_id' => $kejuruan?->id_kejuruan,
            'ditunjuk_oleh' => $penunjuk->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);
    }

    public function test_aktivasi_mode_hanya_untuk_penugasan_milik_sendiri_yang_aktif(): void
    {
        $pj = $this->userByUsername('Ongki');
        $instruktur = $this->userByUsername('Dewi');
        $pelatihan = Pelatihan::firstOrFail();

        $penugasan = $this->penugasan($pj, 'pj', $pelatihan, null);
        $penugasanNonaktif = $this->penugasan(
            $pj,
            'tim',
            Pelatihan::firstOrFail(),
            null,
        );
        $penugasanNonaktif->update(['status' => Penugasan::STATUS_NONAKTIF]);

        $this->actingAs($instruktur)
            ->post(route('mode.activate'), ['assignment_id' => $penugasan->id])
            ->assertForbidden();

        $this->actingAs($pj)
            ->post(route('mode.activate'), ['assignment_id' => $penugasanNonaktif->id])
            ->assertForbidden();

        $this->actingAs($pj)
            ->post(route('mode.activate'), ['assignment_id' => $penugasan->id])
            ->assertRedirect();

        $this->assertSame($penugasan->id, session(Penugasan::SESSION_KEY));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pj->id_user,
            'action' => 'mode.enter',
            'subject_id' => $penugasan->id,
        ]);
        $this->assertNotNull(
            AuditLog::where('action', 'mode.enter')
                ->where('subject_id', $penugasan->id)
                ->first()?->created_at,
        );

        $this->actingAs($pj)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode')
            ->assertSee('Penanggung Jawab');
    }

    public function test_sesi_penugasan_tidak_valid_direset_ke_mode_normal(): void
    {
        $pj = $this->userByUsername('Ongki');
        $penugasan = $this->penugasan($pj, 'pj', Pelatihan::firstOrFail(), null);

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('dashboard'));

        $penugasan->update(['status' => Penugasan::STATUS_NONAKTIF]);

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->get(route('dashboard'))
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertNull(session(Penugasan::SESSION_KEY));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pj->id_user,
            'action' => 'mode.invalid',
        ]);
    }

    public function test_mode_pj_hanya_berlaku_pada_konteks_pelatihan_yang_ditunjuk(): void
    {
        $pj = $this->userByUsername('Ongki');
        $kejuruan = Kejuruan::firstOrFail();
        $pelatihanA = Pelatihan::firstOrFail();
        $pelatihanB = Pelatihan::create([
            'id_kejuruan' => $kejuruan->id_kejuruan,
            'kode_pelatihan' => 'PLT-MODE-TEST-'.uniqid(),
            'nama_pelatihan' => 'Pelatihan Pembanding Mode',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'draft',
            'created_by' => $this->userByUsername('Dewi')->id_user,
        ]);

        $penugasan = $this->penugasan($pj, 'pj', $pelatihanA, null);
        $payload = [
            'kode_materi' => 'MAT-MODE-'.uniqid(),
            'nama_materi' => 'Materi Uji Mode',
            'teori_jam' => 2,
            'praktek_jam' => 2,
        ];

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->post(route('kurikulums.store', $pelatihanB), $payload)
            ->assertForbidden();

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->post(route('kurikulums.store', $pelatihanA), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pj->id_user,
            'action' => 'kurikulum.dibuat',
        ]);
    }

    public function test_penugasan_hanya_dapat_dibuat_oleh_yang_berwenang_dan_tidak_duplikat(): void
    {
        $ketua = $this->userByUsername('Dewi');
        $instruktur = $this->userByUsername('Ongki');
        $pelatihan = Pelatihan::firstOrFail();
        Penugasan::where('user_id', $ketua->id_user)
            ->where('sub_role', 'tim')
            ->where('pelatihan_id', $pelatihan->id_pelatihan)
            ->delete();
        $pjPenugasan = $this->penugasan($instruktur, 'pj', $pelatihan, null);
        $payload = [
            'user_id' => $ketua->id_user,
            'sub_role' => 'tim',
        ];

        $this->actingAs($instruktur)
            ->post(route('penugasans.store', $pelatihan), $payload)
            ->assertForbidden();

        $this->asKetua($ketua)
            ->post(route('penugasans.store', $pelatihan), $payload)
            ->assertForbidden();

        $this->flushSession();

        $this->actingAs($instruktur)
            ->withSession([Penugasan::SESSION_KEY => $pjPenugasan->id])
            ->post(route('penugasans.store', $pelatihan), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('penugasan', [
            'user_id' => $ketua->id_user,
            'sub_role' => 'tim',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'status' => Penugasan::STATUS_AKTIF,
            'ditunjuk_oleh' => $instruktur->id_user,
        ]);

        $this->actingAs($instruktur)
            ->withSession([Penugasan::SESSION_KEY => $pjPenugasan->id])
            ->post(route('penugasans.store', $pelatihan), $payload)
            ->assertSessionHasErrors('user_id');
    }

    public function test_penunjukan_pj_baru_menonaktifkan_penugasan_lama(): void
    {
        $ketua = $this->userByUsername('Dewi');
        $pelatihan = Pelatihan::firstOrFail();
        $pjLama = $this->userByUsername('Ongki');
        $pjBaru = $this->userByUsername('Dewi');

        $penugasanLama = Penugasan::where('user_id', $pjLama->id_user)
            ->where('sub_role', 'pj')
            ->where('pelatihan_id', $pelatihan->id_pelatihan)
            ->where('status', Penugasan::STATUS_AKTIF)
            ->firstOrFail();

        $this->asKetua($ketua)
            ->post(route('pelatihans.assign-pj', $pelatihan), [
                'penanggung_jawab_id' => $pjBaru->id_user,
            ])
            ->assertRedirect();

        $this->assertSame(Penugasan::STATUS_NONAKTIF, $penugasanLama->fresh()->status);
        $this->assertDatabaseHas('penugasan', [
            'user_id' => $pjBaru->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'status' => Penugasan::STATUS_AKTIF,
        ]);
    }

    public function test_role_utama_tetap_berlaku_di_mode_normal(): void
    {
        $superAdmin = $this->userByUsername('Super Admin');
        $ketua = $this->userByUsername('Dewi');
        $manajemen = $this->userByUsername('Aryo');
        $instruktur = $this->userByUsername('Ongki');
        $pelatihan = Pelatihan::firstOrFail();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-users'));
        $this->assertTrue(Gate::forUser($instruktur)->allows('grade-siswa'));
        $this->assertTrue(Gate::forUser($manajemen)->denies('create-pelatihan'));
        $this->assertTrue(Gate::forUser($manajemen)->denies('manage-users'));

        $this->assertTrue(Gate::forUser($ketua)->denies('create-pelatihan'));
        $this->assertTrue(Gate::forUser($ketua)->denies('kelola-kurikulum', $pelatihan));
        $this->assertTrue(Gate::forUser($instruktur)->denies('kelola-kurikulum', $pelatihan));

        $this->asKetua($ketua);
        $this->assertTrue(Gate::forUser($ketua)->allows('create-pelatihan'));

        $this->flushSession();
        $this->assertTrue(Gate::forUser($ketua)->denies('kelola-kurikulum', $pelatihan));
        $this->assertTrue(Gate::forUser($instruktur)->denies('kelola-kurikulum', $pelatihan));
    }

    public function test_logout_menghapus_mode_aktif_dan_mencatat_audit(): void
    {
        $pj = $this->userByUsername('Ongki');
        $penugasan = $this->penugasan($pj, 'pj', Pelatihan::firstOrFail(), null);

        $this->actingAs($pj)
            ->withSession([Penugasan::SESSION_KEY => $penugasan->id])
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertNull(session(Penugasan::SESSION_KEY));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pj->id_user,
            'action' => 'mode.exit',
            'subject_id' => $penugasan->id,
        ]);
    }

    public function test_dewi_dan_ongki_memiliki_tepat_2_switch_role_aktif_dan_login_username_pendek(): void
    {
        $dewi = $this->userByUsername('Dewi');
        $ongki = $this->userByUsername('Ongki');

        $dewiAssignments = $dewi->penugasansAktif()->orderBy('sub_role')->get();
        $this->assertCount(2, $dewiAssignments);
        $this->assertSame(['ketua_kejuruan', 'tim'], $dewiAssignments->pluck('sub_role')->all());

        $ongkiAssignments = $ongki->penugasansAktif()->orderBy('sub_role')->get();
        $this->assertCount(2, $ongkiAssignments);
        $this->assertSame(['pj', 'tim'], $ongkiAssignments->pluck('sub_role')->all());

        $this->actingAs($dewi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ketua Kejuruan')
            ->assertSee('Tim');

        foreach ($dewiAssignments as $assignment) {
            $this->actingAs($dewi)
                ->post(route('mode.activate'), ['assignment_id' => $assignment->id])
                ->assertRedirect();
            $this->assertSame($assignment->id, session(Penugasan::SESSION_KEY));
        }

        $this->flushSession();
        $this->actingAs($ongki)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Penanggung Jawab')
            ->assertSee('Tim');

        foreach ($ongkiAssignments as $assignment) {
            $this->actingAs($ongki)
                ->post(route('mode.activate'), ['assignment_id' => $assignment->id])
                ->assertRedirect();
            $this->assertSame($assignment->id, session(Penugasan::SESSION_KEY));
        }

        User::whereIn('username', ['Dewi', 'Ongki', 'Aryo', 'Satya', 'Surya'])
            ->update(['password' => bcrypt('password')]);

        foreach (['Dewi', 'Ongki', 'Aryo', 'Satya', 'Surya'] as $shortUsername) {
            auth()->logout();
            $this->flushSession();

            $this->post('/login', [
                'username' => $shortUsername,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticated();
            $this->assertSame($shortUsername, auth()->user()->username);
        }

        auth()->logout();
        $this->flushSession();

        $this->post('/login', [
            'username' => 'ongki@simpel.test',
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }
}
