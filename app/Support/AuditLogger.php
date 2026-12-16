<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function __construct(
        private readonly Request $request,
        private readonly AccessResolver $accessResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function log(string $action, ?Model $subject = null, array $context = [], ?User $user = null): void
    {
        $user ??= auth()->user();

        AuditLog::create([
            'user_id' => $user?->id_user,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'context' => $context === [] ? null : $context,
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
        ]);
    }

    /**
     * Aksi penting dicatat hanya ketika sedang berada di mode sub role.
     *
     * @param  array<string, mixed>  $context
     */
    public function logIfActiveMode(string $action, ?Model $subject = null, array $context = []): void
    {
        if ($this->accessResolver->activeAssignment() !== null) {
            $this->log($action, $subject, $context);
        }
    }
}
