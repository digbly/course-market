<?php

namespace Modules\Lms\Http\Requests\Growth;

use Digbly\Core\Support\HtmlSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Promotion;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

class PromotionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        if ($slug === '') {
            $slug = $this->uniqueSlug((string) $this->input('name'));
        } else {
            $slug = Str::slug($slug) ?: $slug;
        }

        $this->merge(['slug' => $slug]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('lms_growth.fields.name'),
            'slug' => __('lms_growth.fields.slug'),
            'description' => __('lms_growth.fields.description'),
            'type' => __('lms_growth.fields.type'),
            'value' => __('lms_growth.fields.value'),
            'starts_at' => __('lms_growth.fields.starts_at'),
            'ends_at' => __('lms_growth.fields.ends_at'),
            'priority' => __('lms_growth.fields.priority'),
            'applies_to' => __('lms_growth.fields.applies_to'),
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
        $percent = $this->input('type') === Promotion::TYPE_PERCENT;
        $current = $this->route('promotion');
        $currentKey = $current instanceof Promotion ? $current->getKey() : $current;

        $uniqueSlug = Rule::unique('lms_promotions', 'slug');

        if (filled($currentKey)) {
            $uniqueSlug->ignore($currentKey);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:190', 'alpha_dash', $uniqueSlug],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in([Promotion::TYPE_PERCENT, Promotion::TYPE_FIXED])],
            'value' => $percent
                ? ['required', 'integer', 'between:0,100']
                : ['required', $money, 'not_regex:/^0+(\.0+)?$/'],
            'starts_at' => ['required', 'date'],
            'ends_at' => array_values(array_filter([
                'nullable',
                'date',
                $this->filled('starts_at') ? 'after:starts_at' : null,
            ])),
            'is_active' => ['boolean'],
            'banner_media_id' => ['nullable', 'string', 'max:64'],
            'content' => ['nullable', 'string'],
            'applies_to' => ['required', Rule::in([
                Promotion::APPLIES_TO_ALL,
                Promotion::APPLIES_TO_COURSES,
                Promotion::APPLIES_TO_CATEGORIES,
            ])],
            'priority' => ['nullable', 'integer', 'min:0'],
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
        $current = $this->route('promotion');
        $existing = $current instanceof Promotion ? $current : null;
        $content = $data['content'] ?? null;

        if (filled($content)) {
            $content = app(HtmlSanitizer::class)->sanitize((string) $content);
        }

        return [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => filled($data['description'] ?? null) ? $data['description'] : null,
            'type' => $data['type'],
            'value' => $data['type'] === Promotion::TYPE_PERCENT
                ? (int) $data['value']
                : Money::toMinor((string) $data['value'], $currency),
            'starts_at' => $data['starts_at'],
            'ends_at' => filled($data['ends_at'] ?? null) ? $data['ends_at'] : null,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : ($existing?->is_active ?? true),
            'banner_media_id' => filled($data['banner_media_id'] ?? null) ? $data['banner_media_id'] : null,
            'content' => filled($content) ? $content : null,
            'applies_to' => $data['applies_to'],
            'priority' => (int) ($data['priority'] ?? 0),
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

    protected function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: Str::lower(Str::random(8)), 180, '');
        $slug = $base;
        $current = $this->route('promotion');
        $currentKey = $current instanceof Promotion ? $current->getKey() : $current;

        for ($i = 2; $this->slugTaken($slug, $currentKey); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    protected function slugTaken(string $slug, mixed $ignore): bool
    {
        return DB::table('lms_promotions')
            ->where('slug', $slug)
            ->when(filled($ignore), fn ($query) => $query->where('id', '!=', $ignore))
            ->exists();
    }
}
