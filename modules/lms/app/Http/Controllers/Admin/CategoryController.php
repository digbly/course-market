<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Http\Requests\Admin\CategoryRequest;
use Modules\Lms\Http\Requests\Admin\TagRequest;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Tag;
use Modules\Lms\Services\AuditLogger;

class CategoryController extends Controller
{
    use AuthorizesAdmin, SyncsTranslations;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $categories = Category::query()
            ->with(['translations', 'parent.translations'])
            ->withCount('courses')
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'translations',
                fn (Builder $translations) => $translations->where('name', 'like', "%{$search}%")
            ))
            ->ordered()
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $tags = Tag::query()
            ->withCount('courses')
            ->orderBy('name')
            ->get();

        return view('lms::admin.categories.index', [
            'title' => __('lms_catalog.admin.categories.title'),
            'categories' => $categories,
            'tags' => $tags,
            'search' => $search,
            'abilities' => $this->abilities($request),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category(['is_active' => true, 'position' => 0]));
    }

    public function edit(Category $category): View
    {
        return $this->form($category->load('translations'));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request): void {
            $category = Category::query()->create([
                'parent_id' => $data['parent_id'] ?? null,
                'position' => (int) ($data['position'] ?? 0),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'image_media_id' => $data['image_media_id'] ?? null,
            ]);

            $this->syncTranslations($category, $data['translations']);

            app(AuditLogger::class)->log('category.created', $category, null, [], (string) $request->user()?->getKey());
        });

        return redirect()
            ->route('admin.lms.categories.index')
            ->with('success', __('lms_catalog.admin.categories.notices.created'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($category, $data, $request): void {
            $category->update([
                'parent_id' => array_key_exists('parent_id', $data) ? ($data['parent_id'] ?? null) : $category->parent_id,
                'position' => array_key_exists('position', $data) ? (int) ($data['position'] ?? 0) : $category->position,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $category->is_active,
                'image_media_id' => array_key_exists('image_media_id', $data)
                    ? ($data['image_media_id'] ?? null)
                    : $category->image_media_id,
            ]);

            $this->syncTranslations($category, $data['translations']);

            app(AuditLogger::class)->log('category.updated', $category, null, [], (string) $request->user()?->getKey());
        });

        return redirect()
            ->route('admin.lms.categories.index')
            ->with('success', __('lms_catalog.admin.categories.notices.updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        app(AuditLogger::class)->log('category.deleted', $category, null, [], (string) request()->user()?->getKey());

        return redirect()
            ->route('admin.lms.categories.index')
            ->with('success', __('lms_catalog.admin.categories.notices.deleted'));
    }

    public function tagsStore(TagRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $name = trim((string) $data['name']);
        $slug = filled($data['slug'] ?? null)
            ? trim((string) $data['slug'])
            : Tag::uniqueSlug($name);

        $tag = Tag::query()->create([
            'name' => $name,
            'slug' => $slug,
        ]);

        app(AuditLogger::class)->log('tag.created', $tag, null, [], (string) $request->user()?->getKey());

        return redirect()
            ->route('admin.lms.categories.index')
            ->with('success', __('lms_catalog.admin.categories.notices.tag_created'));
    }

    public function tagsUpdate(TagRequest $request, Tag $tag): RedirectResponse
    {
        $data = $request->validated();
        $name = trim((string) $data['name']);
        $slug = filled($data['slug'] ?? null)
            ? trim((string) $data['slug'])
            : Tag::uniqueSlug($name, (string) $tag->getKey());

        $tag->update([
            'name' => $name,
            'slug' => $slug,
        ]);

        app(AuditLogger::class)->log('tag.updated', $tag, null, [], (string) $request->user()?->getKey());

        return redirect()
            ->route('admin.lms.categories.index')
            ->with('success', __('lms_catalog.admin.categories.notices.tag_updated'));
    }

    public function tagsDestroy(Tag $tag): RedirectResponse
    {
        $tag->delete();

        app(AuditLogger::class)->log('tag.deleted', $tag, null, [], (string) request()->user()?->getKey());

        return redirect()
            ->route('admin.lms.categories.index')
            ->with('success', __('lms_catalog.admin.categories.notices.tag_deleted'));
    }

    protected function form(Category $category): View
    {
        $parents = Category::query()
            ->with('translations')
            ->ordered()
            ->get()
            ->reject(fn (Category $candidate) => $category->exists
                && in_array((string) $candidate->getKey(), $this->selfAndDescendantIds($category), true))
            ->values();

        $imageUrl = lms_media_url($category->image_media_id);

        return view('lms::admin.categories.form', [
            'title' => $category->exists
                ? __('lms_catalog.admin.categories.edit_title')
                : __('lms_catalog.admin.categories.create_title'),
            'category' => $category,
            'parents' => $parents,
            'locales' => Language::formLocales(),
            'imagePreview' => $imageUrl ? ['url' => $imageUrl, 'thumb_url' => $imageUrl] : null,
            'abilities' => [
                'create' => $this->allows(request(), Permission::CategoriesCreate->value),
                'update' => $this->allows(request(), Permission::CategoriesUpdate->value),
                'delete' => $this->allows(request(), Permission::CategoriesDelete->value),
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    protected function selfAndDescendantIds(Category $category): array
    {
        /** @var Collection<int, Category> $all */
        $all = Category::query()->get(['id', 'parent_id']);
        $ids = [(string) $category->getKey()];
        $changed = true;

        while ($changed) {
            $changed = false;

            foreach ($all as $candidate) {
                if ($candidate->parent_id !== null
                    && in_array((string) $candidate->parent_id, $ids, true)
                    && ! in_array((string) $candidate->getKey(), $ids, true)) {
                    $ids[] = (string) $candidate->getKey();
                    $changed = true;
                }
            }
        }

        return $ids;
    }

    /**
     * @return array<string, bool>
     */
    protected function abilities(Request $request): array
    {
        return [
            'create' => $this->allows($request, Permission::CategoriesCreate->value),
            'update' => $this->allows($request, Permission::CategoriesUpdate->value),
            'delete' => $this->allows($request, Permission::CategoriesDelete->value),
        ];
    }
}
