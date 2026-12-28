@extends('frontend.layout')

@section('title', $metaTitle ?? __('frontend.pricing_title'))
@section('meta_description', $metaDescription ?? __('frontend.pricing_subtitle'))
@section('canonical', \App\Support\Lms\PublicRoute::url('pricing', [], 'pricing'))

@section('content')
    @php
        $plans = $plans ?? collect();
        $planCourseCounts = $planCourseCounts ?? [];
        $hasCartRoute = $hasCartRoute ?? false;
        $faqItems = __('frontend.pricing_faq_items');
        $faqItems = is_array($faqItems) ? $faqItems : [];
    @endphp

    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <header class="mb-10 rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-12 text-center sm:px-10">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-600">{{ __('frontend.pricing') }}</p>
            <h1 class="mx-auto mt-2 max-w-3xl text-3xl font-black tracking-tight text-slate-900 sm:text-4xl">{{ $heading ?? __('frontend.pricing_title') }}</h1>
            <p class="mx-auto mt-3 max-w-2xl text-sm leading-7 text-slate-600 sm:text-base">{{ $subheading ?? __('frontend.pricing_subtitle') }}</p>
        </header>

        @if ($plans->isEmpty())
            <div class="card-surface mx-auto flex max-w-xl flex-col items-center px-6 py-12 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'credit-card', 'class' => 'h-7 w-7'])
                </span>
                <h2 class="mt-4 text-lg font-bold text-slate-900">{{ __('frontend.pricing_no_plans_title') }}</h2>
                <p class="mt-1 max-w-md text-sm text-slate-500">{{ __('frontend.pricing_no_plans_description') }}</p>
                <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-primary mt-5">{{ __('frontend.pricing_browse_courses') }}</a>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    @php
                        $isFeatured = $loop->count > 1 && $loop->iteration === 2;
                        $interval = __('frontend.interval_'.$plan->billing_interval);
                        $everyLabel = (int) $plan->interval_count > 1
                            ? __('frontend.interval_every', ['count' => (int) $plan->interval_count, 'interval' => $interval])
                            : $interval;
                        $features = is_array($plan->features) ? $plan->features : [];
                        $courseCount = (int) ($planCourseCounts[(string) $plan->getKey()] ?? 0);
                    @endphp
                    <div class="relative flex h-full flex-col rounded-2xl border p-6 sm:p-7 {{ $isFeatured ? 'border-brand-300 bg-white shadow-xl shadow-brand-900/10 lg:-mt-3 lg:mb-3' : 'border-slate-200/80 bg-white shadow-sm shadow-slate-900/[0.03]' }}">
                        @if ($isFeatured)
                            <span class="absolute -top-3 left-1/2 -translate-x-1/2 chip bg-brand-600 text-white shadow-md shadow-brand-600/25">{{ __('frontend.pricing_current_plan') }}</span>
                        @endif

                        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ $plan->displayName() }}</h2>
                        @if ($plan->displayDescription())
                            <p class="mt-1.5 text-sm leading-6 text-slate-500">{{ $plan->displayDescription() }}</p>
                        @endif

                        <div class="mt-5 flex flex-wrap items-baseline gap-1.5">
                            <span class="text-3xl font-black tracking-tight text-slate-900">{{ lms_money((int) $plan->price) }}</span>
                            <span class="text-sm font-medium text-slate-500">/ {{ $everyLabel }}</span>
                        </div>

                        <form method="POST" action="{{ $hasCartRoute ? \App\Support\Lms\PublicRoute::url('cart.items.store') : '' }}" class="mt-5">
                            @csrf
                            @if ($hasCartRoute)
                                <input type="hidden" name="item_type" value="subscription_plan">
                                <input type="hidden" name="item_id" value="{{ $plan->getKey() }}">
                                <button type="submit" class="{{ $isFeatured ? 'btn-primary' : 'btn-secondary' }} w-full">
                                    {{ __('frontend.pricing_subscribe') }}
                                    @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-4 w-4'])
                                </button>
                            @else
                                <p class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-center text-xs font-medium text-slate-500">{{ __('frontend.pricing_cart_unavailable') }}</p>
                            @endif
                        </form>

                        <div class="mt-6 flex-1 border-t border-slate-100 pt-5">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('frontend.pricing_includes') }}</p>
                            <ul class="mt-3 space-y-2.5 text-sm text-slate-600">
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                                        @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                                    </span>
                                    <span>{{ $plan->is_all_courses ? __('frontend.pricing_all_courses') : __('frontend.pricing_courses_count', ['count' => $courseCount]) }}</span>
                                </li>
                                @if ($plan->community_access)
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                                            @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                                        </span>
                                        <span>{{ __('frontend.pricing_community_access') }}</span>
                                    </li>
                                @endif
                                @foreach ($features as $feature)
                                    @php
                                        $featureText = is_array($feature) ? ($feature['text'] ?? $feature['title'] ?? $feature['name'] ?? '') : (string) $feature;
                                    @endphp
                                    @if ($featureText !== '')
                                        <li class="flex items-start gap-2.5">
                                            <span class="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                                                @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                                            </span>
                                            <span>{{ $featureText }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if (count($faqItems) > 0)
            <section class="mx-auto mt-14 max-w-3xl">
                <h2 class="text-center text-2xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.pricing_faq_title') }}</h2>
                <div class="mt-6 space-y-3">
                    @foreach ($faqItems as $faq)
                        <details class="card-surface group overflow-hidden">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 text-sm font-bold text-slate-900 hover:bg-brand-50/40">
                                {{ $faq['question'] ?? '' }}
                                @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 shrink-0 text-slate-400 transition-transform group-open:rotate-180'])
                            </summary>
                            <p class="border-t border-slate-100 px-5 py-4 text-sm leading-6 text-slate-600">{{ $faq['answer'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
