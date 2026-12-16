<?php

namespace App\Http\Middleware;

use App\Support\AccessResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotReadOnly
{
    public function __construct(private AccessResolver $accessResolver)
    {
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $isManajemen = false;

        if ($user) {
            if (method_exists($user, 'isManajemen')) {
                $isManajemen = $user->isManajemen();
            } elseif (method_exists($user, 'hasRole')) {
                $isManajemen = $user->hasRole('manajemen');
            } else {
                $role = $user->role ?? $user->user_role ?? null;
                $isManajemen = is_string($role) && strtolower($role) === 'manajemen';
            }
        }

        if ($isManajemen) {
            if (!$request->isMethod('get') && !$request->isMethod('head')) {
                // Saat mode penugasan aktif, wewenang berasal dari penugasan,
                // bukan role utama. Gate/FormRequest tetap memeriksa konteks,
                // jadi middleware tidak boleh memblokir aksi mode tersebut.
                if ($this->accessResolver->activeAssignment($user) !== null) {
                    return $next($request);
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Role Manajemen hanya memiliki izin melihat data (View Only).'
                    ], 403);
                }

                return back()->with('error', 'Akses ditolak: Akun Manajemen hanya memiliki izin melihat data (View Only) tanpa hak mengubah data.');
            }
        }

        return $next($request);
    }
}
