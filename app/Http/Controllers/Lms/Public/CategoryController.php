<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\FrontendController;
use App\Support\Lms\CatalogQuery;
use App\Support\Lms\PublicRoute;
use App\Support\ThemeMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Lms\Models\Category;

class CategoryController extends FrontendController
{
    public function show(Request $request, string $slug, CatalogQuery $catalog): View
    {
        /** @var Category $category */
        $category = Category::query()
            ->active()
            ->with(['translations', 'parent.translations'])
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $categoryIds = $catalog->categoryIds($category);
        $courses = $catalog->paginate($request, $categoryIds, (int) config('frontend.courses_per_page', 12));
        $options = $catalog->filterOptions();

        $children = $category->children()
            ->active()
            ->with('translations')
            ->withCount(['courses as published_courses_count' => fn (Builder $query) => $query->published()])
            ->orderBy('position')
            ->get();

        $description = $category->displayDescription();
        $image = lms_media_url($category->image_media_id, ThemeMedia::asset(ThemeMedia::categoryIcon(($category->translated()?->slug ?? ''))));

        return $this->render('frontend.pages.category', [
            'category' => $category,
            'children' => $children,
            'courses' => $courses,
            'categories' => $options['categories'],
            'levels' => $options['levels'],
            'languages' => $options['languages'],
            'categoryImage' => $image,
            'heading' => $category->displayName(),
            'subheading' => $description,
            'metaTitle' => $category->translated()?->meta_title ?: $category->displayName(),
            'metaDescription' => $category->translated()?->meta_description ?: $description,
            'canonical' => PublicRoute::url('categories.show', ['slug' => ($category->translated()?->slug ?? '')], 'categories/'.($category->translated()?->slug ?? '')),
        ]);
    }
}
