<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ListsPosts;
use App\Support\PostPresenter;
use Digbly\Core\Blog\Jobs\IncrementPostViews;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PostController extends FrontendController
{
    use ListsPosts;

    public function show(string $slug): View
    {
        $post = $this->publishedPostsQuery()
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        IncrementPostViews::dispatch($post->getKey());

        $post->views++;

        $comments = $post->comments()
            ->approved()
            ->whereNull('parent_id')
            ->with(['replies' => fn ($query) => $query->approved()->with('author')])
            ->with('author')
            ->latest()
            ->paginate((int) config('frontend.per_page', 20))
            ->withQueryString()
            ->through(fn ($comment) => PostPresenter::comment($comment))
            ->toArray();

        $presented = PostPresenter::post($post, true);

        $related = $this->publishedPostsQuery()
            ->whereKeyNot($post->getKey())
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn ($item) => PostPresenter::post($item))
            ->values()
            ->all();

        return $this->render('frontend.pages.post', [
            'post' => $presented,
            'comments' => $comments,
            'relatedPosts' => $related,
            'commentStatus' => session('comment_status'),
            'metaTitle' => $presented['title'],
            'metaDescription' => $presented['description'],
        ]);
    }
}
