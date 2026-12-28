<?php

namespace Modules\Lms\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use Modules\Lms\Models\Course;
use Modules\Lms\Support\Currency;
use Modules\Lms\Support\Money;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $course = $this->route('course');
        $courseId = $course instanceof Course ? (string) $course->getKey() : null;

        $translations = collect((array) $this->input('translations'))
            ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null))
            ->map(function (array $row) use ($courseId): array {
                $locale = (string) ($row['locale'] ?? '');

                if (blank($row['slug'] ?? null)) {
                    $row['slug'] = $this->freeSlug((string) $row['name'], $locale, $courseId);
                }

                return $row;
            })
            ->values()
            ->all();

        $tags = $this->input('tags');

        if (is_array($tags)) {
            $tags = implode(', ', array_filter(array_map('strval', $tags)));
        }

        $objectives = $this->input('objectives');

        if (is_array($objectives)) {
            $objectives = implode("\n", array_filter(array_map('strval', $objectives)));
        }

        $this->merge([
            'translations' => $translations,
            'tags' => $tags,
            'objectives' => $objectives,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $base = Currency::base();
        $pattern = Money::pattern($base);
        $maxImageKb = (int) config('lms.media.max_image_mb', 20) * 1024;

        return [
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:5', 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.slug' => ['required', 'string', 'max:190', 'alpha_dash'],
            'translations.*.short_description' => ['nullable', 'string', 'max:1000'],
            'translations.*.description' => ['nullable', 'string'],
            'translations.*.meta_title' => ['nullable', 'string', 'max:255'],
            'translations.*.meta_description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'uuid', 'exists:lms_categories,id'],
            'tags' => ['nullable', 'string', 'max:2000'],
            'level' => ['nullable', 'in:beginner,intermediate,advanced,all'],
            'language' => ['nullable', 'string', 'max:5'],
            'thumbnail' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxImageKb],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxImageKb],
            'thumbnail_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
            'cover_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
            'intro_video_url' => ['nullable', 'url:http,https', 'max:2048'],
            'price' => ['nullable', 'string', 'regex:'.$pattern],
            'compare_at_price' => ['nullable', 'string', 'regex:'.$pattern],
            'sale_price' => ['nullable', 'string', 'regex:'.$pattern],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'access_duration_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'audience' => ['nullable', 'string', 'max:5000'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'completion_conditions' => ['nullable', 'array'],
            'completion_conditions.*' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $course = $this->route('course');
            $courseId = $course instanceof Course ? (string) $course->getKey() : null;

            foreach ((array) $this->input('translations') as $index => $row) {
                if ($this->slugTaken((string) ($row['slug'] ?? ''), (string) ($row['locale'] ?? ''), $courseId)) {
                    $validator->errors()->add(
                        "translations.{$index}.slug",
                        __('lms_catalog.validation.slug_taken_locale')
                    );
                }
            }

            $starts = $this->input('sale_starts_at');
            $ends = $this->input('sale_ends_at');

            if (filled($starts) && filled($ends) && strtotime((string) $ends) <= strtotime((string) $starts)) {
                $validator->errors()->add('sale_ends_at', __('lms_catalog.validation.sale_window_invalid'));
            }
        });
    }

    public function attributes(): array
    {
        return [
            'translations' => __('lms.fields.name'),
            'translations.*.name' => __('lms.fields.name'),
            'translations.*.slug' => __('lms.fields.slug'),
            'translations.*.short_description' => __('lms_catalog.instructor.courses.fields.tags'),
            'category_id' => __('lms_catalog.instructor.courses.fields.category'),
            'price' => __('lms_catalog.instructor.courses.fields.price'),
            'compare_at_price' => __('lms_catalog.instructor.courses.fields.compare_at_price'),
            'sale_price' => __('lms_catalog.instructor.courses.fields.sale_price'),
            'thumbnail' => __('lms_catalog.instructor.courses.fields.thumbnail'),
            'cover' => __('lms_catalog.instructor.courses.fields.cover'),
        ];
    }

    public function messages(): array
    {
        return [
            'price.regex' => __('lms_catalog.validation.price_invalid'),
            'compare_at_price.regex' => __('lms_catalog.validation.price_invalid'),
            'sale_price.regex' => __('lms_catalog.validation.price_invalid'),
            'sale_ends_at.after' => __('lms_catalog.validation.sale_window_invalid'),
            'thumbnail.mimes' => __('lms_catalog.validation.upload_mimes'),
            'cover.mimes' => __('lms_catalog.validation.upload_mimes'),
        ];
    }

    protected function slugTaken(string $slug, string $locale, ?string $courseId): bool
    {
        return DB::table('lms_course_translations')
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($courseId !== null, fn ($query) => $query->where('course_id', '!=', $courseId))
            ->exists();
    }

    protected function freeSlug(string $name, string $locale, ?string $courseId): string
    {
        $base = Str::limit(Str::slug($name) ?: 'course', 170, '');
        $slug = $base;

        for ($i = 2; $this->slugTaken($slug, $locale, $courseId); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
