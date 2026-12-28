@php
    $categories = $widget['data']['categories'] ?? ($data['categories'] ?? []);
@endphp
<section class="card-surface p-5">
    <h3 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-900">
        @include('frontend.components.icon', ['name' => 'folder', 'class' => 'h-4 w-4 text-brand-600'])
        {{ $widget['label'] ?? __('frontend.categories') }}
    </h3>

    @if (count($categories) === 0)
        <p class="text-sm text-slate-500">{{ __('frontend.widget_no_categories') }}</p>
    @else
        <ul class="space-y-1">
            @foreach ($categories as $category)
                <li>
                    <a href="{{ $category['url'] ?? '#' }}" class="flex items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-sm text-slate-600 transition-colors hover:bg-brand-50 hover:text-brand-700">
                        <span>{{ $category['name'] }}</span>
                        @if (is_numeric($category['posts_count'] ?? null))
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">{{ $category['posts_count'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
