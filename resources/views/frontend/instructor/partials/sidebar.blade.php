@php
    $messages = $messages ?? trans('frontend');
    $authInstructorProfile = $authInstructorProfile ?? null;
    $isActive = function (array|string $patterns): bool {
        foreach ((array) $patterns as $pattern) {
            if (request()->routeIs('frontend.'.$pattern) || request()->routeIs('frontend.locale.'.$pattern)) {
                return true;
            }
        }

        return false;
    };

    $groups = [
        $messages['sidebar_instructor_tools'] => [
            ['label' => $messages['sidebar_dashboard'], 'route' => 'instructor.dashboard', 'fallback' => 'instructor', 'icon' => 'dashboard', 'active' => ['instructor.dashboard']],
            ['label' => $messages['sidebar_profile'], 'route' => 'instructor.profile.edit', 'fallback' => 'instructor/profile', 'icon' => 'user', 'active' => ['instructor.profile.*']],
            ['label' => $messages['sidebar_courses'], 'route' => 'instructor.courses.index', 'fallback' => 'instructor/courses', 'icon' => 'book-open', 'active' => ['instructor.courses.*', 'instructor.media.*']],
            ['label' => $messages['sidebar_media'], 'route' => 'instructor.media.index', 'fallback' => 'instructor/media', 'icon' => 'image', 'active' => ['instructor.media.*']],
            ['label' => $messages['sidebar_quizzes'], 'route' => 'instructor.quizzes.index', 'fallback' => 'instructor/quizzes', 'icon' => 'clipboard', 'active' => ['instructor.quizzes.*', 'instructor.quiz-questions.*']],
            ['label' => $messages['sidebar_assignments'], 'route' => 'instructor.assignments.index', 'fallback' => 'instructor/assignments', 'icon' => 'file-text', 'active' => ['instructor.assignments.*', 'instructor.submissions.*']],
            ['label' => $messages['sidebar_live_sessions'], 'route' => 'instructor.live.index', 'fallback' => 'instructor/live', 'icon' => 'video', 'active' => ['instructor.live.*']],
            ['label' => $messages['sidebar_students'], 'route' => 'instructor.students.index', 'fallback' => 'instructor/students', 'icon' => 'users', 'active' => ['instructor.students.*']],
            ['label' => $messages['sidebar_qa'], 'route' => 'instructor.qa.index', 'fallback' => 'instructor/qa', 'icon' => 'message', 'active' => ['instructor.qa.*']],
            ['label' => $messages['sidebar_discussions'], 'route' => 'instructor.discussions.index', 'fallback' => 'instructor/discussions', 'icon' => 'chat', 'active' => ['instructor.discussions.*']],
            ['label' => $messages['sidebar_reviews'], 'route' => 'instructor.reviews.index', 'fallback' => 'instructor/reviews', 'icon' => 'star', 'active' => ['instructor.reviews.*']],
            ['label' => $messages['sidebar_ai_assistant'], 'route' => 'instructor.ai-assistant.index', 'fallback' => 'instructor/ai-assistant', 'icon' => 'sparkles', 'active' => ['instructor.ai-assistant.*']],
        ],
        $messages['sidebar_revenue'] => [
            ['label' => $messages['sidebar_coupons'], 'route' => 'instructor.coupons.index', 'fallback' => 'instructor/coupons', 'icon' => 'ticket', 'active' => ['instructor.coupons.*']],
            ['label' => $messages['sidebar_revenue'], 'route' => 'instructor.revenue.index', 'fallback' => 'instructor/revenue', 'icon' => 'bar-chart', 'active' => ['instructor.revenue.*']],
            ['label' => $messages['sidebar_commissions'], 'route' => 'instructor.commissions.index', 'fallback' => 'instructor/commissions', 'icon' => 'percent', 'active' => ['instructor.commissions.*']],
            ['label' => $messages['sidebar_balance'], 'route' => 'instructor.balance.index', 'fallback' => 'instructor/balance', 'icon' => 'wallet', 'active' => ['instructor.balance.*']],
            ['label' => $messages['sidebar_payouts'], 'route' => 'instructor.payouts.index', 'fallback' => 'instructor/payouts', 'icon' => 'banknote', 'active' => ['instructor.payouts.*']],
            ['label' => $messages['sidebar_reports'], 'route' => 'instructor.reports.index', 'fallback' => 'instructor/reports', 'icon' => 'chart', 'active' => ['instructor.reports.*']],
        ],
    ];
@endphp

<aside class="hidden lg:block" aria-label="{{ __('frontend.portal_nav_aria') }}">
    <nav class="card-surface sticky top-28 max-h-[calc(100vh-8rem)] space-y-5 overflow-y-auto p-3.5">
        @unless ($authInstructorProfile)
            <a href="{{ \App\Support\Lms\PublicRoute::url('instructor.apply', [], 'instructor/apply') }}" class="flex items-start gap-2.5 rounded-xl border border-brand-200 bg-gradient-to-br from-brand-50 to-accent-50 p-3 text-sm font-semibold text-brand-800 transition-colors hover:border-brand-300 {{ $isActive(['instructor.apply', 'instructor.apply.*']) ? 'ring-2 ring-brand-300' : '' }}">
                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white">
                    @include('frontend.components.icon', ['name' => 'graduation-cap', 'class' => 'h-4 w-4'])
                </span>
                <span class="min-w-0">
                    <span class="block">{{ $messages['sidebar_become_instructor'] }}</span>
                    <span class="mt-0.5 block text-xs font-medium text-brand-700/80">{{ $messages['sidebar_apply_status'] }}</span>
                </span>
            </a>
        @endunless

        @foreach ($groups as $groupLabel => $links)
            <div>
                <p class="px-2.5 pb-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-slate-400">{{ $groupLabel }}</p>
                <ul class="space-y-1">
                    @foreach ($links as $link)
                        @php $active = $isActive($link['active'] ?? [$link['route']]); @endphp
                        <li>
                            <a
                                href="{{ \App\Support\Lms\PublicRoute::url($link['route'], [], $link['fallback']) }}"
                                @if ($active) aria-current="page" @endif
                                class="flex items-center gap-2.5 rounded-xl px-2.5 py-2.5 text-sm font-semibold transition-colors {{ $active ? 'bg-brand-600 text-white shadow-sm shadow-brand-600/20' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700' }}"
                            >
                                @include('frontend.components.icon', ['name' => $link['icon'], 'class' => 'h-4 w-4 shrink-0'])
                                <span class="truncate">{{ $link['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>

<nav class="lg:hidden" aria-label="{{ __('frontend.portal_nav_aria') }}">
    <div class="flex gap-2 overflow-x-auto pb-2 [-ms-overflow-style:none] [scrollbar-width:none]">
        @unless ($authInstructorProfile)
            <a href="{{ \App\Support\Lms\PublicRoute::url('instructor.apply', [], 'instructor/apply') }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-brand-600 px-3 py-2 text-xs font-semibold text-white">
                @include('frontend.components.icon', ['name' => 'graduation-cap', 'class' => 'h-3.5 w-3.5'])
                {{ $messages['sidebar_become_instructor'] }}
            </a>
        @endunless
        @foreach ($groups as $links)
            @foreach ($links as $link)
                @php $active = $isActive($link['active'] ?? [$link['route']]); @endphp
                <a
                    href="{{ \App\Support\Lms\PublicRoute::url($link['route'], [], $link['fallback']) }}"
                    @if ($active) aria-current="page" @endif
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold transition-colors {{ $active ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-brand-50 hover:text-brand-700' }}"
                >
                    @include('frontend.components.icon', ['name' => $link['icon'], 'class' => 'h-3.5 w-3.5'])
                    {{ $link['label'] }}
                </a>
            @endforeach
        @endforeach
    </div>
</nav>
