@php
    $courses = $widget['data']['courses'] ?? ($data['courses'] ?? []);
@endphp
<section class="card-surface p-5">
    <h3 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-900">
        @include('frontend.components.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4 text-brand-600'])
        {{ $widget['label'] ?? __('frontend.widget_featured_courses') }}
    </h3>

    @if (count($courses) === 0)
        <p class="text-sm text-slate-500">{{ __('frontend.widget_no_courses') }}</p>
    @else
        <ul class="space-y-3">
            @foreach ($courses as $course)
                @php
                    $slug = $course->displaySlug();
                    $url = \App\Support\Lms\PublicRoute::url('courses.show', ['slug' => $slug], 'courses/'.$slug);
                    $thumb = $course->thumbnailUrl(\App\Support\ThemeMedia::coursePlaceholder($slug));
                @endphp
                <li>
                    <a href="{{ $url }}" class="group flex items-center gap-3 rounded-xl p-1.5 transition-colors hover:bg-brand-50/70">
                        <img src="{{ $thumb }}" alt="" class="h-14 w-20 shrink-0 rounded-lg object-cover" loading="lazy">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-800 group-hover:text-brand-700">{{ $course->displayName() }}</span>
                            <span class="mt-0.5 block text-xs font-bold {{ $course->isFree() ? 'text-emerald-600' : 'text-slate-600' }}">
                                {{ $course->isFree() ? __('frontend.free') : lms_money($course->effectivePrice()) }}
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
