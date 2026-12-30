@php
    $data = $data ?? [];
    $title = $data['title'] ?? __('frontend.block_posts_title');
    $description = $data['description'] ?? __('frontend.block_posts_description');
    $posts = $data['posts'] ?? [];
    $url = $data['url'] ?? \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog');
    $urlLabel = $data['url_label'] ?? __('frontend.block_view_all_posts');
@endphp

<section class="space-y-6">
    @include('frontend.components.section-heading', [
        'sectionEyebrow' => __('frontend.blog'),
        'sectionTitle' => $title,
        'sectionDescription' => $description,
        'sectionActionUrl' => $url,
        'sectionActionLabel' => $urlLabel,
    ])

    @if (count($posts) === 0)
        <div class="card-surface flex flex-col items-center justify-center px-6 py-10 text-center">
            @include('frontend.components.icon', ['name' => 'file-text', 'class' => 'h-8 w-8 text-brand-300'])
            <p class="mt-3 text-sm font-medium text-slate-600">{{ __('frontend.block_posts_empty') }}</p>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
    @endif
</section>
