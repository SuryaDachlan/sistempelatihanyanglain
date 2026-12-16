<?php

namespace App\Support;

use App\Models\Kejuruan;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Models\User;

class AccessResolver
{
    private ?Penugasan $activeAssignment = null;

    private bool $activeAssignmentLoaded = false;

    private ?int $cachedUserId = null;

    private mixed $cachedAssignmentId = null;

    /**
     * Satu titik keputusan: role utama menang, lalu penugasan aktif.
     *
     * @param  array<string, mixed>  $context
     */
    public function allows(User $user, string $ability, array $context = []): bool
    {
        if (! $user->status_aktif) {
            return false;
        }

        $assignment = $this->activeAssignment($user);

        // Mode Ketua Kejuruan adalah mode baca-saja yang ketat: hanya ability
        // yang secara eksplisit diberikan pada penugasan ketua_kejuruan yang
        // berlaku. Ini mencegah ability role utama (mis. grade-siswa) bocor ke
        // mode Ketua Kejuruan.
        if ($assignment?->sub_role === 'ketua_kejuruan') {
            return $this->assignmentAllows($user, $ability, $context);
        }

        if ($this->roleAllows($user, $ability, $context)) {
            return true;
        }

        return $this->assignmentAllows($user, $ability, $context);
    }

    public function activeAssignment(?User $user = null): ?Penugasan
    {
        $user ??= auth()->user();

        if ($user === null) {
            return null;
        }

        $assignmentId = session(Penugasan::SESSION_KEY);

        if (($assignmentId === null || $assignmentId === '') && app()->bound('request')) {
            $request = request();
            $assignmentId = $request->header('X-Active-Assignment', $request->attributes->get('active_assignment_id'));
        }

        if ($this->activeAssignmentLoaded
            && $this->cachedUserId === $user->id_user
            && $this->cachedAssignmentId === $assignmentId) {
            return $this->activeAssignment;
        }

        // Cache mengikuti user + sesi agar singleton aman bila request
        // diproses ulang dalam satu proses (misalnya test/Octane).
        $this->activeAssignmentLoaded = true;
        $this->cachedUserId = $user->id_user;
        $this->cachedAssignmentId = $assignmentId;

        if (! is_numeric($assignmentId)) {
            return $this->activeAssignment = null;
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
            $assignment = null;
        }

        return $this->activeAssignment = $assignment;
    }

    public function activeSubRole(?User $user = null): ?string
    {
        return $this->activeAssignment($user)?->sub_role;
    }

    public function clearActiveAssignment(): void
    {
        if (app()->bound('session')) {
            session()->forget(Penugasan::SESSION_KEY);
        }

        if (app()->bound('request')) {
            request()->attributes->remove('active_assignment_id');
        }

        $this->activeAssignment = null;
        $this->activeAssignmentLoaded = false;
        $this->cachedUserId = null;
        $this->cachedAssignmentId = null;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function roleAllows(User $user, string $ability, array $context): bool
    {
        $abilities = config('access.roles.'.$user->role, []);

        if (! is_array($abilities) || ! in_array($ability, $abilities, true)) {
            return false;
        }

        return $this->contextAllows($user, $ability, $context, null);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function assignmentAllows(User $user, string $ability, array $context): bool
    {
        $assignment = $this->activeAssignment($user);

        if ($assignment === null) {
            return false;
        }

        $abilities = config('access.assignments.'.$assignment->sub_role.'.abilities', []);

        if (! is_array($abilities) || ! in_array($ability, $abilities, true)) {
            return false;
        }

        return $this->contextAllows($user, $ability, $context, $assignment);
    }

    /**
     * Konteks wajib cocok untuk penugasan. Role utama tetap memakai
     * Pelatihan::isManagedBy() agar aturan lama tidak berubah.
     *
     * @param  array<string, mixed>  $context
     */
    private function contextAllows(User $user, string $ability, array $context, ?Penugasan $assignment): bool
    {
        $contextual = config('access.contextual', []);

        if (! is_array($contextual) || ! in_array($ability, $contextual, true)) {
            return true;
        }

        $pelatihan = $this->resolvePelatihan($context['pelatihan'] ?? null);
        $kejuruan = $this->resolveKejuruan($context['kejuruan'] ?? null);

        if ($assignment !== null) {
            if ($pelatihan !== null) {
                if ($assignment->pelatihan_id !== null
                    && (int) $assignment->pelatihan_id !== (int) $pelatihan->getKey()) {
                    return false;
                }

                if ($assignment->kejuruan_id !== null
                    && (int) $assignment->kejuruan_id !== (int) $pelatihan->id_kejuruan) {
                    return false;
                }

                if ($assignment->pelatihan_id === null && $assignment->kejuruan_id === null) {
                    return false;
                }
            }

            if ($kejuruan !== null
                && $assignment->kejuruan_id !== null
                && (int) $assignment->kejuruan_id !== (int) $kejuruan->getKey()) {
                return false;
            }

            return true;
        }

        // Super Admin bersifat global untuk ability yang memang diberikan role-nya.
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($kejuruan !== null
            && $user->role === 'Ketua Kejuruan'
            && (int) $kejuruan->getKey() !== (int) $user->kejuruan_id) {
            return false;
        }

        if ($pelatihan !== null && ! $pelatihan->isManagedBy($user)) {
            return false;
        }

        return true;
    }

    private function resolvePelatihan(mixed $value): ?Pelatihan
    {
        if ($value instanceof Pelatihan) {
            return $value;
        }

        if (is_numeric($value)) {
            return Pelatihan::find((int) $value);
        }

        return null;
    }

    private function resolveKejuruan(mixed $value): ?Kejuruan
    {
        if ($value instanceof Kejuruan) {
            return $value;
        }

        if (is_numeric($value)) {
            return Kejuruan::find((int) $value);
        }

        return null;
    }
}
