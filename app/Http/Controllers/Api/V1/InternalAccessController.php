<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\V1\Concerns\ApiResponds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InternalAccessController extends Controller
{
    use ApiResponds;
    public function mode(Request $request): JsonResponse
    {
        $user = $request->user();
        $assignments = AuthController::userAssignments($user->id_user);
        $activeAssignment = app(\App\Support\AccessResolver::class)->activeAssignment($user);

        $assignment = null;
        if ($activeAssignment) {
            $assignment = [
                'id' => $activeAssignment->id,
                'sub_role' => $activeAssignment->sub_role,
                'pelatihan_id' => $activeAssignment->pelatihan_id,
                'kejuruan_id' => $activeAssignment->kejuruan_id,
                'label' => $activeAssignment->label(),
                'context_label' => $activeAssignment->contextLabel(),
            ];
        }

        $activeRole = $activeAssignment?->sub_role ?? $user->role;
        $capabilitiesMap = [
            'Super Admin' => ['manage-users', 'manage-kejuruan', 'manage-skkni', 'view-data'],
            'Ketua Kejuruan' => ['create-pelatihan', 'update-status-pelatihan', 'assign-pj', 'view-data'],
            'Instruktur' => ['laporan-mengajar', 'grade-siswa', 'view-data'],
            'Manajemen' => ['view-data'],
            'pj' => ['edit-pelatihan-detail', 'assign-tim', 'view-data'],
            'tim' => ['add-siswa', 'manage-kurikulum', 'set-jadwal', 'manage-bahan', 'view-data'],
            'ketua_kejuruan' => ['create-pelatihan', 'update-status-pelatihan', 'assign-pj', 'view-data'],
        ];

        return $this->api([
            'active_role' => $activeRole,
            'active_assignment' => $assignment,
            'capabilities' => $capabilitiesMap[$activeRole] ?? [],
            'available_assignments' => $assignments,
        ]);
    }

    public function activateMode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'assignment_id' => ['required', 'integer'],
        ]);

        $user = $request->user();
        if ($user->isSuperAdmin()) {
            return $this->api(['message' => 'Super Admin tidak memiliki mode penugasan.'], 403);
        }

        $assignment = \App\Models\Penugasan::with(['pelatihan', 'kejuruan'])
            ->whereKey($validated['assignment_id'])
            ->where('user_id', $user->id_user)
            ->where('status', \App\Models\Penugasan::STATUS_AKTIF)
            ->first();

        if ($assignment === null
            || ($assignment->pelatihan_id !== null && $assignment->pelatihan === null)
            || ($assignment->kejuruan_id !== null && $assignment->kejuruan === null)) {
            return $this->api(['message' => 'Penugasan tidak valid untuk akun ini.'], 403);
        }

        return $this->api([
            'message' => 'Mode penugasan aktif. Kirim header X-Active-Assignment pada request berikutnya.',
            'active_assignment' => [
                'id' => $assignment->id,
                'sub_role' => $assignment->sub_role,
                'pelatihan_id' => $assignment->pelatihan_id,
                'kejuruan_id' => $assignment->kejuruan_id,
                'label' => $assignment->label(),
                'context_label' => $assignment->contextLabel(),
            ],
            'header' => ['X-Active-Assignment' => (string) $assignment->id],
        ]);
    }

    public function deactivateMode(): JsonResponse
    {
        app(\App\Support\AccessResolver::class)->clearActiveAssignment();

        return $this->api([
            'message' => 'Mode normal aktif. Jangan kirim header X-Active-Assignment.',
        ]);
    }

    public function abilities(Request $request): JsonResponse
    {
        $user = $request->user();
        $pelatihan = $request->query('pelatihan_id');
        $context = is_numeric($pelatihan) ? ['pelatihan' => (int) $pelatihan] : [];

        $abilities = [
            'manage-users', 'manage-kejuruan', 'manage-skkni', 'create-pelatihan', 'delete-pelatihan',
            'edit-identitas-pelatihan', 'tunjuk-pj', 'kelola-penugasan', 'kelola-pelatihan',
            'kelola-kurikulum', 'kelola-jadwal', 'kelola-barang', 'kelola-siswa', 'grade-siswa',
        ];

        $result = [];
        foreach ($abilities as $ability) {
            $result[$ability] = Gate::forUser($user)->allows($ability, $context ?: null);
        }

        return $this->api(['abilities' => $result, 'context' => $context]);
    }
}
