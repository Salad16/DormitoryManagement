<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Audit trail: one append-only row per important change or transaction event. */
class AuditLogger
{
    public function record(string $action, string $description, ?Model $subject = null, array $meta = [], ?User $actor = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => $actor?->id ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'meta' => $meta ?: null,
        ]);
    }
}
