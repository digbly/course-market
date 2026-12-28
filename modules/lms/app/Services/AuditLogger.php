<?php

namespace Modules\Lms\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Lms\Models\AuditLog;

/**
 * Records sensitive admin and financial actions. Audit rows are append-only.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $action,
        mixed $subject = null,
        ?string $description = null,
        array $properties = [],
        ?string $actorId = null
    ): AuditLog {
        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'user_id' => $actorId ?? Auth::id(),
            'action' => $action,
            'subject_type' => is_object($subject) ? get_class($subject) : null,
            'subject_id' => is_object($subject) && method_exists($subject, 'getKey')
                ? (string) $subject->getKey()
                : (is_scalar($subject) ? (string) $subject : null),
            'description' => $description,
            'properties' => $properties ?: null,
            'ip' => $request?->ip(),
        ]);
    }
}
