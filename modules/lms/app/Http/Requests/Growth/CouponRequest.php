<?php

namespace Modules\Lms\Http\Requests\Growth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

class CouponRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('lms_growth.fields.code'),
            'type' => __('lms_growth.fields.type'),
            'value' => __('lms_growth.fields.value'),
            'min_subtotal' => __('lms_growth.fields.min_subtotal'),
            'max_discount' => __('lms_growth.fields.max_discount'),
            'usage_limit' => __('lms_growth.fields.usage_limit'),
            'per_user_limit' => __('lms_growth.fields.per_user_limit'),
            'starts_at' => __('lms_growth.fields.starts_at'),
            'expires_at' => __('lms_growth.fields.expires_at'),
            'applies_to' => __('lms_growth.fields.applies_to'),
            'instructor_id' => __('lms_growth.fields.instructor'),
            'discount_bearer' => __('lms_growth.fields.discount_bearer'),
            'courses' => __('lms_growth.fields.courses'),
            'categories' => __('lms_growth.fields.categories'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currency = Currency::base();
        $money = 'regex:'.Money::pattern($currency);
        $percent = $this->input('type') === Coupon::TYPE_PERCENT;
        $current = $this->route('coupon');
        $currentKey = $current instanceof Coupon ? $current->getKey() : $current;

        $uniqueCode = Rule::unique('lms_coupons', 'code');

        if (filled($currentKey)) {
            $uniqueCode->ignore($currentKey);
        }

        return [
            'code' => ['required', 'string', 'alpha_dash', 'max:50', $uniqueCode],
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED])],
            'value' => $percent
                ? ['required', 'integer', 'between:0,100']
                : ['required', $money, 'not_regex:/^0+(\.0+)?$/'],
            'min_subtotal' => ['nullable', $money],
            'max_discount' => ['nullable', $money, 'not_regex:/^0+(\.0+)?$/'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => array_values(array_filter([
                'nullable',
                'date',
                $this->filled('starts_at') ? 'after:starts_at' : null,
            ])),
            'is_active' => ['boolean'],
            'applies_to' => ['nullable', Rule::in([
                Coupon::APPLIES_TO_ALL,
                Coupon::APPLIES_TO_COURSES,
                Coupon::APPLIES_TO_CATEGORIES,
                Coupon::APPLIES_TO_INSTRUCTOR,
            ])],
            'instructor_id' => ['nullable', 'uuid', Rule::exists('users', 'id')],
            'discount_bearer' => ['nullable', Rule::in([
                Coupon::BEARER_PLATFORM,
                Coupon::BEARER_INSTRUCTOR,
            ])],
            'first_order_only' => ['boolean'],
            'courses' => ['nullable', 'array'],
            'courses.*' => ['uuid', Rule::exists('lms_courses', 'id')],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['uuid', Rule::exists('lms_categories', 'id')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $data = $this->validated();
        $currency = Currency::base();
        $minor = fn (?string $value): ?int => filled($value) ? Money::toMinor((string) $value, $currency) : null;
        $current = $this->route('coupon');
        $existing = $current instanceof Coupon ? $current : null;

        return [
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => $data['type'] === Coupon::TYPE_PERCENT
                ? (int) $data['value']
                : (int) $minor((string) $data['value']),
            'min_subtotal' => $minor($data['min_subtotal'] ?? null) ?? 0,
            'max_discount' => $minor($data['max_discount'] ?? null),
            'usage_limit' => filled($data['usage_limit'] ?? null) ? (int) $data['usage_limit'] : null,
            'per_user_limit' => filled($data['per_user_limit'] ?? null) ? (int) $data['per_user_limit'] : null,
            'starts_at' => filled($data['starts_at'] ?? null) ? $data['starts_at'] : null,
            'expires_at' => filled($data['expires_at'] ?? null) ? $data['expires_at'] : null,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : ($existing?->is_active ?? true),
            'applies_to' => $data['applies_to'] ?? Coupon::APPLIES_TO_ALL,
            'instructor_id' => filled($data['instructor_id'] ?? null) ? $data['instructor_id'] : null,
            'discount_bearer' => $data['discount_bearer'] ?? Coupon::BEARER_PLATFORM,
            'first_order_only' => $this->has('first_order_only')
                ? $this->boolean('first_order_only')
                : ($existing?->first_order_only ?? false),
        ];
    }

    /**
     * @return list<string>
     */
    public function courseIds(): array
    {
        return array_values(array_filter((array) ($this->validated('courses') ?? []), 'is_string'));
    }

    /**
     * @return list<string>
     */
    public function categoryIds(): array
    {
        return array_values(array_filter((array) ($this->validated('categories') ?? []), 'is_string'));
    }
}
