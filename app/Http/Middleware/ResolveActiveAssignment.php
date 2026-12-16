<?php

namespace App\Http\Middleware;

use App\Models\Penugasan;
use App\Support\AccessResolver;
use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveAssignment
{
    public function __construct(
        private readonly AccessResolver $accessResolver,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Validasi ulang penugasan pada session untuk setiap request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $next($request);
        }

        $assignmentId = session(Penugasan::SESSION_KEY);

        if ($assignmentId) {
            $assignment = $this->findValidAssignment($assignmentId, $user->id_user);

            if ($assignment === null) {
                $this->auditLogger->log('mode.invalid', null, [
                    'assignment_id' => $assignmentId,
                ], $user);

                $this->accessResolver->clearActiveAssignment();

                $message = 'Mode penugasan tidak lagi valid dan telah dikembalikan ke mode normal.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 403);
                }

                return redirect()->back()->with('warning', $message);
            }
        }

        $assignments = $user->isSuperAdmin()
            ? collect()
            : $user->penugasansAktif()
                ->with(['pelatihan', 'kejuruan'])
                ->orderBy('sub_role')
                ->get();

        $activeAssignment = $this->accessResolver->activeAssignment($user);
        $activeModeLabel = $activeAssignment !== null
            ? $activeAssignment->label().' — '.$activeAssignment->contextLabel()
            : $user->role_label;

        View::share('availableAssignments', $assignments);
        View::share('activeAssignment', $activeAssignment);
        View::share('activeModeLabel', $activeModeLabel);

        return $next($request);
    }

    private function findValidAssignment(mixed $assignmentId, int $userId): ?Penugasan
    {
        if (! is_numeric($assignmentId)) {
            return null;
        }

        $assignment = Penugasan::with(['user', 'pelatihan', 'kejuruan'])
            ->whereKey((int) $assignmentId)
            ->where('user_id', $userId)
            ->where('status', Penugasan::STATUS_AKTIF)
            ->first();

        if ($assignment === null
            || ! $assignment->user?->status_aktif
            || $assignment->user?->isSuperAdmin()) {
            return null;
        }

        if ($assignment->pelatihan_id !== null && $assignment->pelatihan === null) {
            return null;
        }

        if ($assignment->kejuruan_id !== null && $assignment->kejuruan === null) {
            return null;
        }

        return $assignment;
    }
}
