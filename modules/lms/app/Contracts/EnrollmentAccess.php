<?php

namespace Modules\Lms\Contracts;

use Carbon\CarbonInterface;

/**
 * Grants, revokes and checks course access. Implemented by the learning
 * domain; commerce and growth call this contract when an order is paid or a
 * subscription becomes active.
 */
interface EnrollmentAccess
{
    public function grant(
        string $userId,
        string $courseId,
        string $source,
        ?string $sourceId = null,
        ?CarbonInterface $expiresAt = null
    ): void;

    /**
     * Revoke every grant for a user/course, optionally limited to one source.
     */
    public function revoke(
        string $userId,
        string $courseId,
        ?string $source = null,
        ?string $sourceId = null
    ): void;

    public function hasAccess(string $userId, string $courseId): bool;
}
