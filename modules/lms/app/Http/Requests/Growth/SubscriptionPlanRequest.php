<?php

namespace Modules\Lms\Http\Requests\Growth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

class SubscriptionPlanRequest extends TranslatedRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $features = $this->input('features');

        if (is_array($features)) {
            $this->merge(['features' => implode("\n", array_map('strval', $features))]);
        }
    }

    protected function translationTable(): string
    {
        return 'lms_subscription_plan_translations';
    }

    protected function translationForeignKey(): string
    {
        return 'plan_id';
    }

    protected function model(): ?Model
    {
        $plan = $this->route('plan');

        return $plan instanceof SubscriptionPlan ? $plan : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'price' => __('lms_growth.fields.price'),
            'billing_interval' => __('lms_growth.fields.billing_interval'),
            'interval_count' => __('lms_growth.fields.interval_count'),
            'features' => __('lms_growth.fields.features'),
            'position' => __('lms_growth.fields.position'),
            'courses' => __('lms_growth.fields.courses'),
            'translations' => __('lms_growth.fields.translations'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currency = Currency::base();
        $money = 'regex:'.Money::pattern($currency);

        return array_merge($this->translationRules(), [
            'is_active' => ['boolean'],
            'price' => ['required', $money],
            'billing_interval' => ['required', Rule::in([
                SubscriptionPlan::INTERVAL_MONTH,
                SubscriptionPlan::INTERVAL_YEAR,
            ])],
            'interval_count' => ['nullable', 'integer', 'min:1', 'max:120'],
            'is_all_courses' => ['boolean'],
            'community_access' => ['boolean'],
            'features' => ['nullable', 'string', 'max:5000'],
            'position' => ['nullable', 'integer', 'min:0'],
            'courses' => ['nullable', 'array'],
            'courses.*' => ['uuid', Rule::exists('lms_courses', 'id')],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $data = $this->validated();
        $currency = Currency::base();
        $current = $this->route('plan');
        $existing = $current instanceof SubscriptionPlan ? $current : null;

        $features = collect(preg_split('/\r\n|\r|\n/', (string) ($data['features'] ?? '')) ?: [])
            ->map(fn ($line) => trim((string) $line))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();

        return [
            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : ($existing?->is_active ?? true),
            'price' => Money::toMinor((string) $data['price'], $currency),
            'billing_interval' => $data['billing_interval'],
            'interval_count' => (int) ($data['interval_count'] ?? 1),
            'is_all_courses' => $this->has('is_all_courses')
                ? $this->boolean('is_all_courses')
                : ($existing?->is_all_courses ?? false),
            'community_access' => $this->has('community_access')
                ? $this->boolean('community_access')
                : ($existing?->community_access ?? true),
            'features' => $features,
            'position' => (int) ($data['position'] ?? 0),
        ];
    }

    /**
     * @return list<string>
     */
    public function courseIds(): array
    {
        return array_values(array_filter((array) ($this->validated('courses') ?? []), 'is_string'));
    }
}
