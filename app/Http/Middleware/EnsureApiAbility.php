<?php

namespace App\Http\Middleware;

use App\Models\Kurikulum;
use App\Support\AccessResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAbility
{
    public function __construct(private readonly AccessResolver $accessResolver)
    {
    }

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $context = $this->resolveContext($request, $ability);

        if (! $this->accessResolver->allows($user, $ability, $context)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk aksi ini.',
                'required_ability' => $ability,
            ], 403);
        }

        return $next($request);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveContext(Request $request, string $ability): array
    {
        $contextual = config('access.contextual', []);
        if (! is_array($contextual) || ! in_array($ability, $contextual, true)) {
            return [];
        }

        $uri = (string) optional($request->route())->uri();

        if (str_contains($uri, 'internal/pelatihans/{id}')) {
            $id = $request->route('id');
            if (is_numeric($id)) {
                return ['pelatihan' => (int) $id];
            }
        }

        if (str_contains($uri, 'internal/kurikulum/{id}/')) {
            $kurikulumId = $request->route('id');
            if (is_numeric($kurikulumId)) {
                $pelatihanId = Kurikulum::query()->whereKey((int) $kurikulumId)->value('id_pelatihan');
                if (is_numeric($pelatihanId)) {
                    return ['pelatihan' => (int) $pelatihanId];
                }
            }
        }

        $pelatihan = $request->route('pelatihan');
        if (is_numeric($pelatihan)) {
            return ['pelatihan' => (int) $pelatihan];
        }

        return [];
    }
}
