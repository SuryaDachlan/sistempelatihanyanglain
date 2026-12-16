<?php

namespace App\Http\Controllers;

use App\Models\Penugasan;
use App\Support\AccessResolver;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SwitchModeController extends Controller
{
    public function activate(Request $request, AccessResolver $accessResolver, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'assignment_id' => ['required', 'integer'],
        ]);

        $user = Auth::user();

        if ($user === null || ! $user->status_aktif) {
            abort(403, 'Akun tidak aktif.');
        }

        if ($user->isSuperAdmin()) {
            abort(403, 'Super Admin tidak memiliki role tambahan.');
        }

        $assignment = Penugasan::with(['pelatihan', 'kejuruan'])
            ->whereKey($validated['assignment_id'])
            ->where('user_id', $user->id_user)
            ->where('status', Penugasan::STATUS_AKTIF)
            ->first();

        if ($assignment === null
            || ($assignment->pelatihan_id !== null && $assignment->pelatihan === null)
            || ($assignment->kejuruan_id !== null && $assignment->kejuruan === null)) {
            abort(403, 'Penugasan tidak valid untuk akun ini.');
        }

        $accessResolver->clearActiveAssignment();
        session([Penugasan::SESSION_KEY => $assignment->id]);

        $auditLogger->log('mode.enter', $assignment, [
            'sub_role' => $assignment->sub_role,
            'context' => $assignment->contextLabel(),
        ], $user);

        return back()->with('success', 'Mode '.$assignment->label().' aktif: '.$assignment->contextLabel().'.');
    }

    public function normal(AccessResolver $accessResolver, AuditLogger $auditLogger): RedirectResponse
    {
        $assignmentId = session(Penugasan::SESSION_KEY);
        $userId = Auth::id();
        $assignment = ($assignmentId && $userId)
            ? Penugasan::whereKey($assignmentId)->where('user_id', $userId)->first()
            : null;

        if ($assignment !== null) {
            $auditLogger->log('mode.exit', $assignment, [
                'sub_role' => $assignment->sub_role,
            ]);
        }

        $accessResolver->clearActiveAssignment();

        return back()->with('success', 'Mode normal aktif.');
    }
}
