<?php

namespace Modules\Lms\Services\Engagement;

use Modules\Lms\Models\Wishlist;

class WishlistService
{
    public function isWishlisted(string $userId, string $courseId): bool
    {
        return Wishlist::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->exists();
    }

    /**
     * Toggle a course in the user's wishlist and return the new state.
     */
    public function toggle(string $userId, string $courseId): bool
    {
        $existing = Wishlist::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        Wishlist::query()->create([
            'user_id' => $userId,
            'course_id' => $courseId,
        ]);

        return true;
    }

    public function remove(string $userId, string $courseId): void
    {
        Wishlist::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->delete();
    }

    public function paginateForUser(string $userId, int $perPage = 12)
    {
        return Wishlist::query()
            ->where('user_id', $userId)
            ->whereHas('course', fn ($query) => $query->published())
            ->with(['course.translations'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }
}
