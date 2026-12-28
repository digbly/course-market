<?php

namespace Modules\Lms\Http\Requests\Growth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

class BundleRequest extends TranslatedRequest
{
    protected function translationTable(): string
    {
        return 'lms_bundle_translations';
    }

    protected function translationForeignKey(): string
    {
        return 'bundle_id';
    }

    protected function model(): ?Model
    {
        $bundle = $this->route('bundle');

        return $bundle instanceof Bundle ? $bundle : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('lms_growth.fields.status'),
            'price' => __('lms_growth.fields.price'),
            'compare_at_price' => __('lms_growth.fields.compare_at_price'),
            'thumbnail_media_id' => __('lms_growth.fields.thumbnail'),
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
            'translations.*.meta_title' => ['nullable', 'string', 'max:255'],
            'translations.*.meta_description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in([Bundle::STATUS_DRAFT, Bundle::STATUS_PUBLISHED])],
            'price' => ['required', $money],
            'compare_at_price' => ['nullable', $money],
            'thumbnail_media_id' => ['nullable', 'string', 'max:64'],
            'position' => ['nullable', 'integer', 'min:0'],
            'courses' => ['required', 'array', 'min:1'],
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

        return [
            'status' => $data['status'],
            'price' => Money::toMinor((string) $data['price'], $currency),
            'compare_at_price' => filled($data['compare_at_price'] ?? null)
                ? Money::toMinor((string) $data['compare_at_price'], $currency)
                : null,
            'thumbnail_media_id' => filled($data['thumbnail_media_id'] ?? null) ? $data['thumbnail_media_id'] : null,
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
