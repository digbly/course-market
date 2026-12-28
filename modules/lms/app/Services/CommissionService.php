<?php

namespace Modules\Lms\Services;

use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;

class CommissionService
{
    public function globalRate(): float
    {
        $value = setting('lms_commission_rate', config('lms.commission.rate', 20));

        return max(0.0, min(100.0, (float) $value));
    }

    public function globalFixed(): int
    {
        $value = setting('lms_commission_fixed', config('lms.commission.fixed', 0));

        return max(0, (int) $value);
    }

    /**
     * @return array{rate: float, source: string}
     */
    public function rateForCourse(Course $course): array
    {
        if ($course->commission_rate !== null && $course->commission_rate !== '') {
            return ['rate' => max(0.0, min(100.0, (float) $course->commission_rate)), 'source' => 'course'];
        }

        if ($course->instructor_id !== null) {
            $override = InstructorProfile::query()
                ->where('user_id', $course->instructor_id)
                ->value('commission_rate');

            if ($override !== null && $override !== '') {
                return ['rate' => max(0.0, min(100.0, (float) $override)), 'source' => 'instructor'];
            }
        }

        return ['rate' => $this->globalRate(), 'source' => 'global'];
    }

    /**
     * Snapshot the commission split for an order item.
     *
     * @return array{
     *     instructor_id: ?string,
     *     commission_rate: float,
     *     commission_fixed: int,
     *     commission_amount: int,
     *     instructor_earnings: int,
     *     platform_earnings: int,
     *     commission_policy: array<string, mixed>
     * }
     */
    public function compute(?Course $course, int $baseNet, string $discountBearer = Coupon::BEARER_PLATFORM, int $discountBase = 0): array
    {
        $baseNet = max(0, $baseNet);
        $discountBase = max(0, min($discountBase, $baseNet));
        $bearer = $discountBearer === Coupon::BEARER_INSTRUCTOR ? Coupon::BEARER_INSTRUCTOR : Coupon::BEARER_PLATFORM;

        if (! $course) {
            return [
                'instructor_id' => null,
                'commission_rate' => 0.0,
                'commission_fixed' => 0,
                'commission_amount' => 0,
                'instructor_earnings' => 0,
                'platform_earnings' => $baseNet,
                'commission_policy' => [
                    'source' => 'platform',
                    'rate' => 0,
                    'fixed' => 0,
                    'discount_bearer' => $bearer,
                    'discount_base' => $discountBase,
                    'commission_base' => $baseNet,
                    'global_rate' => $this->globalRate(),
                    'global_fixed' => $this->globalFixed(),
                ],
            ];
        }

        ['rate' => $rate, 'source' => $source] = $this->rateForCourse($course);
        $fixed = $this->globalFixed();
        $commissionBase = $bearer === Coupon::BEARER_INSTRUCTOR
            ? max(0, $baseNet - $discountBase)
            : $baseNet;

        $commission = (int) round($commissionBase * $rate / 100) + $fixed;
        $commission = max(0, min($commissionBase, $commission));
        $instructor = max(0, $commissionBase - $commission);

        return [
            'instructor_id' => $course->instructor_id,
            'commission_rate' => $rate,
            'commission_fixed' => $fixed,
            'commission_amount' => $commission,
            'instructor_earnings' => $instructor,
            'platform_earnings' => $commission,
            'commission_policy' => [
                'source' => $source,
                'rate' => $rate,
                'fixed' => $fixed,
                'discount_bearer' => $bearer,
                'discount_base' => $discountBase,
                'commission_base' => $commissionBase,
                'global_rate' => $this->globalRate(),
                'global_fixed' => $fixed,
            ],
        ];
    }
}
