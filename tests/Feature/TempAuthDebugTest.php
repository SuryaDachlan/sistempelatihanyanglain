<?php

namespace Tests\Feature;

use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TempAuthDebugTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL only');
        }
    }

    public function test_debug(): void
    {
        $ketua = User::where('username', 'Dewi')->firstOrFail();
        $instruktur = User::where('username', 'Ongki')->firstOrFail();
        $pelatihan = Pelatihan::firstOrFail();
        $pjPenugasan = Penugasan::create([
            'user_id' => $instruktur->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'kejuruan_id' => null,
            'ditunjuk_oleh' => $ketua->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $ketuaPenugasan = $ketua->penugasansAktif()->where('sub_role', 'ketua_kejuruan')->firstOrFail();
        $this->actingAs($ketua)->withSession([Penugasan::SESSION_KEY => $ketuaPenugasan->id]);
        dump('after asKetua', Auth::id(), session(Penugasan::SESSION_KEY));

        $this->flushSession();
        dump('after flush', Auth::id(), session(Penugasan::SESSION_KEY));

        $this->actingAs($instruktur)->withSession([Penugasan::SESSION_KEY => $pjPenugasan->id]);
        dump('after actingAs instruktur', Auth::id(), session(Penugasan::SESSION_KEY));

        $response = $this->post(route('penugasans.store', $pelatihan), [
            'user_id' => $ketua->id_user,
            'sub_role' => 'tim',
        ]);
        dump('response', $response->status(), Auth::id());
        dump(DB::table('penugasan')->where('user_id', $ketua->id_user)->where('sub_role', 'tim')->get()->toArray());

        $this->assertTrue(true);
    }
}
