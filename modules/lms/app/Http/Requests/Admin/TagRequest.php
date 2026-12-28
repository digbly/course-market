<?php

namespace Modules\Lms\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Tag;

class TagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tag = $this->route('tag');
        $ignoreId = $tag instanceof Tag ? (string) $tag->getKey() : null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:190',
                'alpha_dash',
                Rule::unique('lms_tags', 'slug')->ignore($ignoreId),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('lms_catalog.admin.categories.tags.name'),
            'slug' => __('lms_catalog.admin.categories.tags.slug'),
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => __('lms_catalog.validation.slug_taken'),
        ];
    }
}
