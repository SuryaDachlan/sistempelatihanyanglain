<?php

namespace App\Http\Middleware;

use App\Models\Penugasan;
use App\Support\AccessResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiActiveAssignment
{
    public function __construct(private readonly AccessResolver $accessResolver)
    {
    }

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $assignmentId = $request->header('X-Active-Assignment');

        if ($assignmentId === null || $assignmentId === '') {
            $this->accessResolver->clearActiveAssignment();
            return $next($request);
        }

        if (! is_numeric($assignmentId)) {
            return response()->json(['success' => false, 'message' => 'Mode penugasan tidak valid.'], 403);
        }

        $assignment = Penugasan::with(['user', 'pelatihan', 'kejuruan'])
            ->whereKey((int) $assignmentId)
            ->where('user_id', $user->id_user)
            ->where('status', Penugasan::STATUS_AKTIF)
            ->first();

        if ($assignment === null
            || ! $assignment->user?->status_aktif
            || $assignment->user?->isSuperAdmin()
            || ($assignment->pelatihan_id !== null && $assignment->pelatihan === null)
            || ($assignment->kejuruan_id !== null && $assignment->kejuruan === null)) {
            $this->accessResolver->clearActiveAssignment();
            return response()->json([
                'success' => false,
                'message' => 'Mode penugasan tidak lagi valid. Pilih mode aktif yang masih berlaku.',
            ], 403);
        }

        $request->attributes->set('active_assignment_id', (int) $assignmentId);

        // Prime resolver cache for this request.
        $this->accessResolver->activeAssignment($user);

        return $next($request);
    }
}
