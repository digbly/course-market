@extends('frontend.layout')

@section('title', $promotion->name)

@section('content')
    @php
        $courseUrl = fn ($course) => \App\Support\Lms\PublicRoute::url(
            'courses.show',
            [$course->displaySlug() ?: $course->getKey()],
            'courses/'.($course->displaySlug() ?: $course->getKey())
        );
        $canAddToCart = \App\Support\Lms\PublicRoute::has('cart.items.store');
        $banner = lms_media_url($promotion->banner_media_id);
        $discountText = $promotion->type === 'percent'
            ? __('lms_growth.promotion_page.discount_badge', ['percent' => $promotion->value])
            : lms_money($promotion->value).' off';
    @endphp

    <div class="mx-auto w-full max-w-7xl space-y-10 px-4 py-8 sm:px-6 lg:py-10">
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            @if ($banner)
                <img src="{{ $banner }}" alt="{{ $promotion->name }}" class="h-56 w-full object-cover sm:h-72">
            @endif
            <div class="space-y-4 p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-indigo-600 px-3 py-1 text-xs font-semibold text-white">{{ $discountText }}</span>
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ __('lms_growth.promotion_page.ends_soon') }}</span>
                </div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $promotion->name }}</h1>
                @if ($promotion->description)
                    <p class="max-w-2xl text-base leading-7 text-slate-600">{{ $promotion->description }}</p>
                @endif
                <div class="flex flex-wrap gap-x-6 gap-y-1 text-sm text-slate-500">
                    <span>{{ __('lms_growth.promotion_page.starts', ['date' => $promotion->starts_at?->format('Y-m-d')]) }}</span>
                    @if ($promotion->ends_at)
                        <span>{{ __('lms_growth.promotion_page.ends', ['date' => $promotion->ends_at->format('Y-m-d')]) }}</span>
                    @endif
                </div>
                @if (filled($promotion->content))
                    <div class="prose prose-slate mt-6 max-w-none border-t border-slate-100 pt-6">
                        {!! $promotion->content !!}
                    </div>
                @endif
            </div>
        </section>

        <section class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ __('lms_growth.promotion_page.courses') }}</h2>
                <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="inline-flex min-h-6 items-center text-sm font-medium text-indigo-600 hover:text-indigo-500">
                    {{ __('lms_growth.promotion_page.back_to_courses') }}
                </a>
            </div>

            @if ($courses->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_growth.promotion_page.no_courses') }}
                </div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($courses as $course)
                        @if (\Illuminate\Support\Facades\View::exists('frontend.components.course-card'))
                            @include('frontend.components.course-card', ['course' => $course])
                        @else
                            <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                <div class="aspect-video bg-slate-100">
                                    @if ($course->thumbnailUrl())
                                        <img src="{{ $course->thumbnailUrl() }}" alt="{{ $course->displayName() }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="flex h-full items-center justify-center text-2xl font-bold text-slate-400">{{ mb_substr($course->displayName() ?: 'C', 0, 1) }}</div>
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col gap-2 p-5">
                                    <h3 class="text-base font-semibold text-slate-900">
                                        <a href="{{ $courseUrl($course) }}" class="inline-block py-1 hover:text-indigo-600">{{ $course->displayName() }}</a>
                                    </h3>
                                    @if ($course->displayShortDescription())
                                        <p class="line-clamp-2 text-sm text-slate-600">{{ $course->displayShortDescription() }}</p>
                                    @endif
                                    <div class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                                        <span class="text-base font-bold text-slate-900">{{ lms_money($course->effectivePrice()) }}</span>
                                        @if ($course->listPrice() > $course->effectivePrice())
                                            <span class="text-sm text-slate-400 line-through">{{ lms_money($course->listPrice()) }}</span>
                                        @endif
                                        @if ($course->isOnSale())
                                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">-{{ $course->discountPercent() }}%</span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap gap-2 pt-2">
                                        <a href="{{ $courseUrl($course) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                            {{ __('lms_growth.promotion_page.view_course') }}
                                        </a>
                                        @if ($canAddToCart)
                                            <form method="POST" action="{{ \App\Support\Lms\PublicRoute::url('cart.items.store') }}">
                                                @csrf
                                                <input type="hidden" name="item_type" value="course">
                                                <input type="hidden" name="item_id" value="{{ $course->id }}">
                                                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                                                    {{ __('lms_growth.promotion_page.add_to_cart') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
