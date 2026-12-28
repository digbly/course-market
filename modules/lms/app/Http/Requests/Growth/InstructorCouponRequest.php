<?php

namespace Modules\Lms\Http\Requests\Growth;

use Illuminate\Validation\Rule;
use Modules\Lms\Models\Coupon;

class InstructorCouponRequest extends CouponRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['applies_to'], $rules['instructor_id'], $rules['categories'], $rules['categories.*']);

        $instructorId = (string) $this->user()?->getAuthIdentifier();

        $rules['courses.*'] = [
            'uuid',
            Rule::exists('lms_courses', 'id')->where('instructor_id', $instructorId),
        ];
        $rules['discount_bearer'] = ['nullable', Rule::in([
            Coupon::BEARER_PLATFORM,
            Coupon::BEARER_INSTRUCTOR,
        ])];

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $attributes = parent::attributesForModel();
        $current = $this->route('coupon');
        $existing = $current instanceof Coupon ? $current : null;

        $attributes['applies_to'] = Coupon::APPLIES_TO_INSTRUCTOR;
        $attributes['instructor_id'] = (string) $this->user()?->getAuthIdentifier();
        $attributes['discount_bearer'] = $this->filled('discount_bearer')
            ? (string) $this->input('discount_bearer')
            : ($existing?->discount_bearer ?? Coupon::BEARER_INSTRUCTOR);

        return $attributes;
    }

    /**
     * @return list<string>
     */
    public function categoryIds(): array
    {
        return [];
    }
}
