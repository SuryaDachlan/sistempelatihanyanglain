<?php

namespace Tests\Feature;

use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiV1AuthAndAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('API auth/access tests run on MySQL test DB due project migration SQLite incompatibility.');
        }
    }

    private function createUser(string $role = 'Manajemen', array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'nama_lengkap' => $role.' User',
            'username' => strtolower(str_replace(' ', '_', $role)).'_'.fake()->unique()->userName(),
            'password' => Hash::make('password123'),
            'role' => $role,
            'status_aktif' => true,
        ], $overrides));
    }

    private function tokenFor(User $user): string
    {
        $plain = 'test-token-'.fake()->uuid();
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id_user,
            'name' => 'test',
            'token' => hash('sha256', $plain),
            'abilities' => json_encode(['*']),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $plain;
    }

    public function test_login_returns_token_and_user_contract(): void
    {
        $user = $this->createUser('Super Admin', ['username' => 'superadmin_api', 'nama_lengkap' => 'Super Admin API']);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'superadmin_api',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'token',
                'token_type',
                'expires_at',
                'user' => ['id_user', 'nama_lengkap', 'username', 'role', 'status_aktif'],
                'assignments',
            ])
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.username', 'superadmin_api')
            ->assertJsonPath('token_type', 'Bearer');
    }

    public function test_protected_internal_endpoint_requires_token(): void
    {
        $this->getJson('/api/v1/internal/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message']);
    }

    public function test_internal_users_endpoint_forbidden_for_non_super_admin(): void
    {
        $user = $this->createUser('Manajemen', ['username' => 'manajemen_api']);
        $token = $this->tokenFor($user);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/internal/users')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'required_ability']);
    }

    public function test_internal_users_endpoint_allowed_for_super_admin(): void
    {
        $user = $this->createUser('Super Admin', ['username' => 'sa_api']);
        $token = $this->tokenFor($user);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/internal/users')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_active_assignment_header_is_validated_and_can_activate_mode(): void
    {
        $owner = $this->createUser('Ketua Kejuruan', ['username' => 'kajur_api']);
        $token = $this->tokenFor($owner);

        $kejuruanId = DB::table('kejuruan')->insertGetId([
            'kode_kejuruan' => 'KJR-API',
            'nama_kejuruan' => 'Kejuruan API',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pelatihan = Pelatihan::query()->create([
            'kode_pelatihan' => 'PLT-API-001',
            'nama_pelatihan' => 'Pelatihan API',
            'id_kejuruan' => $kejuruanId,
            'status' => 'Draft',
        ]);

        $assignment = Penugasan::query()->create([
            'user_id' => $owner->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'ditunjuk_oleh' => $owner->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/internal/mode/active', ['assignment_id' => $assignment->id])
            ->assertOk()
            ->assertJsonPath('active_assignment.id', $assignment->id)
            ->assertJsonPath('header.X-Active-Assignment', (string) $assignment->id);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Active-Assignment', (string) $assignment->id)
            ->getJson('/api/v1/internal/mode')
            ->assertOk()
            ->assertJsonPath('active_assignment.id', $assignment->id)
            ->assertJsonPath('active_role', 'pj');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Active-Assignment', '999999')
            ->getJson('/api/v1/internal/mode')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message']);
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->createUser('Super Admin', ['username' => 'expired_api']);
        $plain = 'expired-token-'.fake()->uuid();
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id_user,
            'name' => 'test',
            'token' => hash('sha256', $plain),
            'abilities' => json_encode(['*']),
            'expires_at' => now()->subMinute(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->getJson('/api/v1/internal/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Token sudah kedaluwarsa. Silakan login ulang.');
    }

    public function test_assignment_ability_allows_pj_to_update_pelatihan_detail(): void
    {
        $pj = $this->createUser('Instruktur', ['username' => 'pj_api']);
        $token = $this->tokenFor($pj);

        $kejuruanId = DB::table('kejuruan')->insertGetId([
            'kode_kejuruan' => 'KJR-API-2',
            'nama_kejuruan' => 'Kejuruan API 2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pelatihan = Pelatihan::query()->create([
            'kode_pelatihan' => 'PLT-API-002',
            'nama_pelatihan' => 'Pelatihan API 2',
            'id_kejuruan' => $kejuruanId,
            'status' => 'Draft',
        ]);

        $assignment = Penugasan::query()->create([
            'user_id' => $pj->id_user,
            'sub_role' => 'pj',
            'pelatihan_id' => $pelatihan->id_pelatihan,
            'ditunjuk_oleh' => $pj->id_user,
            'status' => Penugasan::STATUS_AKTIF,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/v1/internal/pelatihans/'.$pelatihan->id_pelatihan.'/detail', [
                'nama_pelatihan' => 'Pelatihan API 2 Updated',
            ])
            ->assertStatus(403);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Active-Assignment', (string) $assignment->id)
            ->patchJson('/api/v1/internal/pelatihans/'.$pelatihan->id_pelatihan.'/detail', [
                'nama_pelatihan' => 'Pelatihan API 2 Updated',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_pelatihan', 'Pelatihan API 2 Updated');
    }
}
