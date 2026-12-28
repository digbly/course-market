@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', $title)

@section('content')
    @php
        $indexUrl = \App\Support\Lms\PublicRoute::url('student.subscription.index', [], 'student/subscription');
        $cancelUrl = \App\Support\Lms\PublicRoute::url('student.subscription.cancel', [], 'student/subscription/cancel');
        $renewUrl = \App\Support\Lms\PublicRoute::url('student.subscription.renew', [], 'student/subscription/renew');
        $cartUrl = \App\Support\Lms\PublicRoute::url('cart.items.store', [], 'cart/items');
        $pricingUrl = \App\Support\Lms\PublicRoute::url('pricing', [], 'pricing');
    @endphp

    <div class="space-y-10">
        <header class="space-y-2">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
            <p class="text-sm text-slate-500">{{ __('lms_growth.student.subscription.renew_hint') }}</p>
        </header>

        @if ($current)
            <section class="rounded-2xl border border-indigo-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ __('lms_growth.student.subscription.current') }}</p>
                        <h2 class="text-xl font-bold text-slate-900">{{ $current->plan?->displayName() ?: __('lms_growth.student.subscription.plan') }}</h2>
                        @if ($current->plan?->displayDescription())
                            <p class="max-w-xl text-sm text-slate-600">{{ $current->plan->displayDescription() }}</p>
                        @endif
                    </div>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $current->isActive() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ __('lms_growth.statuses.'.$current->status) }}
                    </span>
                </div>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.subscription.status') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ __('lms_growth.statuses.'.$current->status) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.subscription.period_end') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $current->current_period_end?->format('Y-m-d') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_growth.student.subscription.days_left') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $current->daysRemaining() }}</dd>
                    </div>
                </dl>

                @if ($current->cancel_at_period_end)
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        {{ __('lms_growth.student.subscription.cancel_at_period_end_notice') }}
                    </div>
                @endif

                <div class="mt-6 flex flex-wrap gap-3">
                    <form method="POST" action="{{ $renewUrl }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                            {{ __('lms_growth.student.subscription.renew') }}
                        </button>
                    </form>
                    @if (! $current->cancel_at_period_end && in_array($current->status, ['active', 'past_due'], true))
                        <form method="POST" action="{{ $cancelUrl }}" onsubmit="return confirm(@js(__('lms_growth.student.subscription.cancel_confirm')))">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                {{ __('lms_growth.student.subscription.cancel') }}
                            </button>
                        </form>
                    @endif
                </div>
            </section>
        @else
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-600">
                {{ __('lms_growth.student.subscription.none') }}
            </section>
        @endif

        <section class="space-y-4">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_growth.student.subscription.plans') }}</h2>

            @if ($plans->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    {{ __('lms_growth.student.subscription.empty_plans') }}
                </div>
            @else
                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($plans as $plan)
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <h3 class="text-base font-semibold text-slate-900">{{ $plan->displayName() ?: $plan->id }}</h3>
                            @if ($plan->displayDescription())
                                <p class="mt-1 text-sm text-slate-600">{{ $plan->displayDescription() }}</p>
                            @endif
                            <div class="mt-4 flex items-baseline gap-2">
                                <span class="text-2xl font-bold tracking-tight text-slate-900">{{ lms_money($plan->price) }}</span>
                                <span class="text-sm text-slate-500">
                                    / {{ $plan->interval_count > 1 ? $plan->interval_count.' ' : '' }}{{ $plan->intervalLabel() }}
                                </span>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-1.5">
                                @if ($plan->is_all_courses)
                                    <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">{{ __('lms_growth.student.subscription.all_courses') }}</span>
                                @endif
                                @if ($plan->community_access)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">{{ __('lms_growth.student.subscription.community_access') }}</span>
                                @endif
                            </div>

                            @if (is_array($plan->features) && count($plan->features) > 0)
                                <ul class="mt-4 space-y-1.5 text-sm text-slate-600">
                                    @foreach ($plan->features as $feature)
                                        <li class="flex items-start gap-2">
                                            <span aria-hidden="true" class="mt-1 h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                                            <span>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-4 text-sm text-slate-500">{{ __('lms_growth.student.subscription.no_features') }}</p>
                            @endif

                            @if (! $plan->is_all_courses && $plan->courses->isNotEmpty())
                                <p class="mt-4 text-xs text-slate-500">
                                    {{ __('lms_growth.student.subscription.included_courses') }}:
                                    {{ $plan->courses->map(fn ($course) => $course->displayName() ?: $course->id)->take(4)->implode(', ') }}
                                </p>
                            @endif

                            <div class="mt-6 pt-2">
                                @if ($hasCartRoute)
                                    <form method="POST" action="{{ $cartUrl }}">
                                        @csrf
                                        <input type="hidden" name="item_type" value="subscription_plan">
                                        <input type="hidden" name="item_id" value="{{ $plan->id }}">
                                        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                                            {{ __('lms_growth.student.subscription.get_plan') }}
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ $pricingUrl }}" class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                                        {{ __('lms_growth.student.subscription.get_plan') }}
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
