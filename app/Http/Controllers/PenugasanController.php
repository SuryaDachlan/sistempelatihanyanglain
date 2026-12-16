<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePenugasanRequest;
use App\Models\Pelatihan;
use App\Models\Penugasan;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenugasanController extends Controller
{
    public function store(
        StorePenugasanRequest $request,
        Pelatihan $pelatihan,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $validated = $request->validated();

        $isKetua = $validated['sub_role'] === 'ketua_kejuruan';

        $attributes = [
            'user_id' => $validated['user_id'],
            'sub_role' => $validated['sub_role'],
            'pelatihan_id' => $isKetua ? null : $pelatihan->getKey(),
            'kejuruan_id' => $isKetua ? $pelatihan->id_kejuruan : null,
        ];

        $penugasan = Penugasan::firstOrNew($attributes);
        $penugasan->ditunjuk_oleh = Auth::id();
        $penugasan->status = Penugasan::STATUS_AKTIF;
        $penugasan->save();

        $auditLogger->logIfActiveMode('penugasan.dibuat', $penugasan, [
            'sub_role' => $penugasan->sub_role,
        ]);

        return $this->redirectToPelatihanTab($pelatihan, $request, 'overview')
            ->with('success', 'Penugasan '.$penugasan->label().' berhasil disimpan.');
    }

    public function toggleStatus(Request $request, Penugasan $penugasan, AuditLogger $auditLogger): RedirectResponse
    {
        if ($penugasan->pelatihan_id !== null) {
            $context = $penugasan->pelatihan;
        } elseif ($penugasan->kejuruan_id !== null) {
            $context = $penugasan->kejuruan;
        } else {
            abort(403, 'Akses Ditolak: Konteks penugasan tidak valid.');
        }

        if ($context === null || ! auth()->user()?->can('kelola-penugasan', $context)) {
            abort(403, 'Akses Ditolak: Anda tidak berwenang mengubah penugasan ini.');
        }

        $nextStatus = $penugasan->status === Penugasan::STATUS_AKTIF
            ? Penugasan::STATUS_NONAKTIF
            : Penugasan::STATUS_AKTIF;

        if ($nextStatus === Penugasan::STATUS_AKTIF) {
            $targetUser = $penugasan->user;
            if ($targetUser === null || ! $targetUser->status_aktif || $targetUser->isSuperAdmin()) {
                return back()->with('error', 'Penugasan tidak dapat diaktifkan untuk akun nonaktif atau Super Admin.');
            }
        }

        $penugasan->status = $nextStatus;
        $penugasan->save();

        $auditLogger->logIfActiveMode('penugasan.status-diubah', $penugasan, [
            'status' => $penugasan->status,
        ]);

        if ($context instanceof Pelatihan) {
            return $this->redirectToPelatihanTab($context, $request, 'overview')
                ->with('success', 'Status penugasan berhasil diubah menjadi '.$penugasan->status.'.');
        }

        return back()->with('success', 'Status penugasan berhasil diubah menjadi '.$penugasan->status.'.');
    }
}
