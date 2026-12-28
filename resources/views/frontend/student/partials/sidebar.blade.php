@php
    $messages = $messages ?? trans('frontend');
    $authUser = $authUser ?? auth('web')->user();
    $isActive = function (array|string $patterns): bool {
        foreach ((array) $patterns as $pattern) {
            if (request()->routeIs('frontend.'.$pattern) || request()->routeIs('frontend.locale.'.$pattern)) {
                return true;
            }
        }

        return false;
    };

    $groups = [
        $messages['sidebar_learning'] => [
            ['label' => $messages['sidebar_dashboard'], 'route' => 'student.dashboard', 'fallback' => 'student', 'icon' => 'dashboard', 'active' => ['student.dashboard']],
            ['label' => $messages['sidebar_my_courses'], 'route' => 'student.courses.index', 'fallback' => 'student/courses', 'icon' => 'book-open', 'active' => ['student.courses.*', 'student.learn', 'student.quizzes.*']],
            ['label' => $messages['sidebar_live_sessions'], 'route' => 'student.live.index', 'fallback' => 'student/live', 'icon' => 'video', 'active' => ['student.live.*']],
            ['label' => $messages['sidebar_assignments'], 'route' => 'student.assignments.index', 'fallback' => 'student/assignments', 'icon' => 'clipboard', 'active' => ['student.assignments.*']],
            ['label' => $messages['sidebar_notes'], 'route' => 'student.notes.index', 'fallback' => 'student/notes', 'icon' => 'notebook', 'active' => ['student.notes.*']],
            ['label' => $messages['sidebar_bookmarks'], 'route' => 'student.bookmarks.index', 'fallback' => 'student/bookmarks', 'icon' => 'bookmark', 'active' => ['student.bookmarks.*']],
            ['label' => $messages['sidebar_certificates'], 'route' => 'student.certificates.index', 'fallback' => 'student/certificates', 'icon' => 'award', 'active' => ['student.certificates.*']],
            ['label' => $messages['sidebar_ai_tutor'], 'route' => 'student.ai-tutor.index', 'fallback' => 'student/ai-tutor', 'icon' => 'sparkles', 'active' => ['student.ai-tutor.*']],
        ],
        $messages['sidebar_account'] => [
            ['label' => $messages['sidebar_subscription'], 'route' => 'student.subscription.index', 'fallback' => 'student/subscription', 'icon' => 'credit-card', 'active' => ['student.subscription.*']],
            ['label' => $messages['sidebar_wishlist'], 'route' => 'student.wishlist.index', 'fallback' => 'student/wishlist', 'icon' => 'heart', 'active' => ['student.wishlist.*']],
            ['label' => $messages['sidebar_orders'], 'route' => 'student.orders.index', 'fallback' => 'student/orders', 'icon' => 'receipt', 'active' => ['student.orders.*', 'student.payments.*']],
            ['label' => $messages['sidebar_reviews'], 'route' => 'student.reviews.index', 'fallback' => 'student/reviews', 'icon' => 'star', 'active' => ['student.reviews.*']],
            ['label' => $messages['sidebar_affiliate'], 'route' => 'student.affiliate.index', 'fallback' => 'student/affiliate', 'icon' => 'share', 'active' => ['student.affiliate.*']],
            ['label' => $messages['sidebar_notifications'], 'route' => 'student.notifications.index', 'fallback' => 'student/notifications', 'icon' => 'bell', 'active' => ['student.notifications.*']],
            ['label' => $messages['sidebar_profile'], 'route' => 'student.profile.edit', 'fallback' => 'student/profile', 'icon' => 'user', 'active' => ['student.profile.*']],
            ['label' => $messages['sidebar_security'], 'route' => 'student.security.index', 'fallback' => 'student/security', 'icon' => 'shield', 'active' => ['student.security.*']],
        ],
    ];
@endphp

<aside class="hidden lg:block" aria-label="{{ __('frontend.portal_nav_aria') }}">
    <nav class="card-surface sticky top-28 max-h-[calc(100vh-8rem)] space-y-5 overflow-y-auto p-3.5">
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
