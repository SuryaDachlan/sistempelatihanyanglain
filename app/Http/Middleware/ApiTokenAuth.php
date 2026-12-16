<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated. Token diperlukan.'], 401);
        }

        $hashed = hash('sha256', $token);

        $record = DB::table('personal_access_tokens')
            ->where('token', $hashed)
            ->where('tokenable_type', User::class)
            ->first();

        if (! $record) {
            return response()->json(['success' => false, 'message' => 'Token tidak valid atau sudah dicabut.'], 401);
        }

        if ($record->expires_at && now()->greaterThan($record->expires_at)) {
            DB::table('personal_access_tokens')->where('id', $record->id)->delete();
            return response()->json(['success' => false, 'message' => 'Token sudah kedaluwarsa. Silakan login ulang.'], 401);
        }

        $user = User::query()->find($record->tokenable_id);

        if (! $user || ! $user->status_aktif) {
            return response()->json(['success' => false, 'message' => 'Akun tidak ditemukan atau tidak aktif.'], 401);
        }

        DB::table('personal_access_tokens')
            ->where('id', $record->id)
            ->update(['last_used_at' => now()]);

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
