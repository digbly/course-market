<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\Concerns\ListsPosts;
use App\Http\Controllers\FrontendController;
use App\Support\PostPresenter;
use Digbly\Core\Blog\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class BlogController extends FrontendController
{
    use ListsPosts;

    public function index(): View
    {
        $posts = $this->publishedPostsQuery()
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->withQueryString()
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        $categories = Category::query()
            ->with('translations')
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->orderBy('created_at')
            ->get()
            ->map(fn (Category $category) => PostPresenter::category($category))
            ->values()
            ->all();

        return $this->render('frontend.pages.blog-index', [
            'posts' => $posts,
            'categories' => $categories,
            'heading' => __('frontend.blog_title'),
            'subheading' => __('frontend.blog_subtitle'),
            'metaTitle' => __('frontend.blog_title'),
            'metaDescription' => __('frontend.blog_subtitle'),
        ]);
    }
}
