<?php

namespace Modules\Lms\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use Modules\Lms\Models\Category;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $translations = collect((array) $this->input('translations'))
            ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null))
            ->map(function (array $row): array {
                $locale = (string) ($row['locale'] ?? '');

                if (blank($row['slug'] ?? null)) {
                    $row['slug'] = $this->freeSlug((string) $row['name'], $locale);
                }

                return $row;
            })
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
            'parent_id' => ['nullable', 'uuid', 'exists:lms_categories,id'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'image_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:5', 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.slug' => ['required', 'string', 'max:190', 'alpha_dash'],
            'translations.*.description' => ['nullable', 'string', 'max:5000'],
            'translations.*.meta_title' => ['nullable', 'string', 'max:255'],
            'translations.*.meta_description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ((array) $this->input('translations') as $index => $row) {
                if ($this->slugTaken((string) ($row['slug'] ?? ''), (string) ($row['locale'] ?? ''))) {
                    $validator->errors()->add(
                        "translations.{$index}.slug",
                        __('lms_catalog.validation.slug_taken_locale')
                    );
                }
            }

            $category = $this->route('category');
            $categoryId = $category instanceof Category ? (string) $category->getKey() : null;
            $parentId = $this->input('parent_id');
            $seen = [];

            while ($categoryId !== null && $parentId && ! isset($seen[$parentId])) {
                if ((string) $parentId === $categoryId) {
                    $validator->errors()->add('parent_id', __('lms_catalog.validation.parent_cycle'));

                    return;
                }

                $seen[$parentId] = true;
                $parentId = Category::query()->whereKey($parentId)->value('parent_id');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'parent_id' => __('lms_catalog.admin.categories.fields.parent'),
            'position' => __('lms_catalog.admin.categories.fields.position'),
            'is_active' => __('lms_catalog.admin.categories.fields.is_active'),
            'image_media_id' => __('lms_catalog.admin.categories.fields.image'),
            'translations' => __('lms.fields.name'),
            'translations.*.name' => __('lms.fields.name'),
            'translations.*.slug' => __('lms.fields.slug'),
            'translations.*.description' => __('lms.fields.description'),
        ];
    }

    protected function categoryModel(): ?Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : null;
    }

    protected function slugTaken(string $slug, string $locale): bool
    {
        $category = $this->categoryModel();

        return DB::table('lms_category_translations')
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($category !== null, fn ($query) => $query->where('category_id', '!=', $category->getKey()))
            ->exists();
    }

    protected function freeSlug(string $name, string $locale): string
    {
        $base = Str::limit(Str::slug($name) ?: Str::lower(Str::random(8)), 170, '');
        $slug = $base;

        for ($i = 2; $this->slugTaken($slug, $locale); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
