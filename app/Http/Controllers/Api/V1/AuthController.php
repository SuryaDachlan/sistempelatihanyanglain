<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\V1\Concerns\ApiResponds;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ApiResponds;
    public function publicRegister(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::query()->create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'telepon' => $validated['telepon'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'Peserta',
            'status_aktif' => true,
        ]);

        $plainTextToken = Str::random(64);
        $expiresAt = now()->addDays((int) config('auth.api_token_ttl_days', 7));

        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id_user,
            'name' => 'public-portal',
            'token' => hash('sha256', $plainTextToken),
            'abilities' => json_encode(['public']),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->api([
            'message' => 'Akun peserta berhasil dibuat.',
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('username', $validated['username'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->api(['message' => 'Username atau password salah.'], 422);
        }

        if (! $user->status_aktif) {
            return $this->api(['message' => 'Akun Anda sedang dinonaktifkan.'], 403);
        }

        $plainTextToken = Str::random(64);
        $expiresAt = now()->addDays((int) config('auth.api_token_ttl_days', 7));

        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id_user,
            'name' => $validated['device_name'] ?? 'api-client',
            'token' => hash('sha256', $plainTextToken),
            'abilities' => json_encode(['*']),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->api([
            'message' => 'Login berhasil.',
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => $this->userPayload($user),
            'assignments' => self::userAssignments($user->id_user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->api([
            'user' => $this->userPayload($user),
            'assignments' => self::userAssignments($user->id_user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();

        if ($token) {
            DB::table('personal_access_tokens')
                ->where('token', hash('sha256', $token))
                ->delete();
        }

        return $this->api(['message' => 'Berhasil logout.']);
    }

    public static function userAssignments(int $userId)
    {
        return DB::table('penugasan as pg')
            ->leftJoin('pelatihan as p', 'pg.pelatihan_id', '=', 'p.id_pelatihan')
            ->leftJoin('kejuruan as k', 'pg.kejuruan_id', '=', 'k.id_kejuruan')
            ->where('pg.user_id', $userId)
            ->where('pg.status', 'aktif')
            ->select(
                'pg.id',
                'pg.sub_role',
                'pg.pelatihan_id',
                'pg.kejuruan_id',
                'p.nama_pelatihan',
                'k.nama_kejuruan'
            )
            ->orderBy('pg.id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        return [
            'id_user' => $user->id_user,
            'nama_lengkap' => $user->nama_lengkap,
            'username' => $user->username,
            'email' => $user->email,
            'telepon' => $user->telepon,
            'role' => $user->role,
            'kejuruan_id' => $user->kejuruan_id,
            'status_aktif' => (bool) $user->status_aktif,
        ];
    }
}
