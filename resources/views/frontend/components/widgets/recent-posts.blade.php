@php
    $posts = $widget['data']['posts'] ?? ($data['posts'] ?? []);
@endphp
<section class="card-surface p-5">
    <h3 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-900">
        @include('frontend.components.icon', ['name' => 'file-text', 'class' => 'h-4 w-4 text-brand-600'])
        {{ $widget['label'] ?? __('frontend.recent_posts') }}
    </h3>

    @if (count($posts) === 0)
        <p class="text-sm text-slate-500">{{ __('frontend.widget_no_posts') }}</p>
    @else
        <ul class="space-y-3">
            @foreach ($posts as $post)
                <li>
                    <a href="{{ $post['url'] ?? '#' }}" class="block py-1 text-sm font-semibold leading-snug text-slate-700 transition-colors hover:text-brand-700">{{ $post['title'] }}</a>
                    <span class="mt-0.5 block text-xs text-slate-400">{{ ! empty($post['created_at']) ? \Illuminate\Support\Carbon::parse($post['created_at'])->format('M j, Y') : '' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
