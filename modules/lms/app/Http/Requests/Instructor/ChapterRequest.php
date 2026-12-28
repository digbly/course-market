<?php

namespace Modules\Lms\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;

class ChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $translations = collect((array) $this->input('translations'))
            ->filter(fn ($row) => is_array($row) && blank($row['title'] ?? null) === false)
            ->values()
            ->all();

        $this->merge(['translations' => $translations]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:5', 'distinct'],
            'translations.*.title' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'translations.*.title' => __('lms_catalog.instructor.curriculum.chapters.form_title'),
            'translations.*.description' => __('lms_catalog.instructor.curriculum.chapters.form_description'),
        ];
    }
}
