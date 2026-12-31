@extends('frontend.layout')

@php
    /** @var \Modules\Lms\Models\Course $course */
    $translation = $course->translated();
    $name = $course->displayName();
    $shortDescription = $course->displayShortDescription();
    $description = $course->displayDescription();
    $safeDescription = $description ? app(\Digbly\Core\Support\HtmlSanitizer::class)->sanitize($description) : null;
    $instructor = $course->instructor;
    $profile = $course->instructorProfile;
    $instructorName = $profile?->displayName() ?: $instructor?->name;
    $instructorUrl = $profile && $profile->isApproved()
        ? \App\Support\Lms\PublicRoute::url('instructors.show', ['slug' => $profile->slug], 'instructors/'.$profile->slug)
        : null;
    $category = $course->category;
    $isFree = $course->isFree();
    $effective = $course->effectivePrice();
    $list = $course->listPrice();
    $discount = $course->discountPercent();
    $levelLabel = __('frontend.level_'.$course->level);
    $accessLabel = $course->access_duration_days
        ? __('frontend.access_duration_days', ['days' => (int) $course->access_duration_days])
        : __('frontend.lifetime_access');
    $objectives = is_array($course->objectives) ? $course->objectives : [];
    $courseUrl = $canonical ?? \App\Support\Lms\PublicRoute::url('courses.show', ['slug' => $course->displaySlug()], 'courses/'.$course->displaySlug());
    $reviewsTotal = method_exists($reviews, 'total') ? (int) $reviews->total() : count($reviews);
    $chaptersCount = count($chapters);
    $lessonTypes = [
        'video' => ['icon' => 'video', 'label' => __('lms.common.course')],
        'text' => ['icon' => 'file-text', 'label' => __('frontend.lesson')],
        'pdf' => ['icon' => 'file-text', 'label' => __('frontend.lesson')],
        'audio' => ['icon' => 'monitor', 'label' => __('frontend.lesson')],
        'live' => ['icon' => 'calendar', 'label' => __('frontend.lesson')],
        'quiz' => ['icon' => 'clipboard', 'label' => __('frontend.lesson')],
        'assignment' => ['icon' => 'clipboard', 'label' => __('frontend.lesson')],
        'external_link' => ['icon' => 'external', 'label' => __('frontend.lesson')],
    ];
    $reviewRating = (string) request()->query('review_rating', '');
    $reviewSort = (string) request()->query('review_sort', 'newest');
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $name,
        'description' => $metaDescription ?: $shortDescription,
        'image' => $thumbnail,
        'url' => $courseUrl,
        'inLanguage' => $course->language,
        'provider' => ['@type' => 'Organization', 'name' => $siteName],
        'instructor' => $instructorName ? ['@type' => 'Person', 'name' => $instructorName] : null,
        'offers' => [
            '@type' => 'Offer',
            'price' => $schemaPrice ?? '0.00',
            'priceCurrency' => $schemaCurrency ?? 'USD',
            'availability' => 'https://schema.org/InStock',
            'url' => $courseUrl,
        ],
    ]);
    if ((int) $course->rating_count > 0 && (float) $course->rating_avg > 0) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format((float) $course->rating_avg, 1, '.', ''),
            'reviewCount' => (int) $course->rating_count,
        ];
    }
@endphp

@section('title', $metaTitle ?? $name)
@section('meta_description', $metaDescription ?? $shortDescription ?? '')
@section('canonical', $canonical ?? url()->current())
@section('og_type', $ogType ?? 'product')
@section('og_title', $metaTitle ?? $name)
@section('og_description', $metaDescription ?? $shortDescription ?? '')
@section('og_image', $ogImage ?? $thumbnail ?? '')

@push('head')
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="{{ __('frontend.breadcrumb_label') }}">
            <a href="{{ home_url() }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.home') }}</a>
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ __('frontend.courses') }}</a>
            @if ($category)
                @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
                <a href="{{ \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => ($category->translated()?->slug ?? "")], 'categories/'.($category->translated()?->slug ?? "")) }}" class="inline-flex min-h-6 items-center hover:text-brand-700">{{ $category->displayName() }}</a>
            @endif
            @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-3.5 w-3.5 text-slate-300'])
            <span class="min-w-0 truncate font-semibold text-slate-800">{{ $name }}</span>
        </nav>

        <header class="relative mb-8 overflow-hidden rounded-3xl border border-brand-100 bg-gradient-to-br from-brand-50 via-white to-accent-50 px-6 py-8 sm:px-10">
            @if (! empty($cover) && $cover !== ($thumbnail ?? null))
                <img src="{{ $cover }}" alt="" class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-10" aria-hidden="true">
            @endif
            <div class="relative">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($category)
                        <a href="{{ \App\Support\Lms\PublicRoute::url('categories.show', ['slug' => ($category->translated()?->slug ?? "")], 'categories/'.($category->translated()?->slug ?? "")) }}" class="chip bg-brand-600 text-white shadow-sm">{{ $category->displayName() }}</a>
                    @endif
                    <span class="chip bg-white text-slate-600 ring-1 ring-slate-200">{{ $levelLabel }}</span>
                    @if ($hasAccess)
                        <span class="chip bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                            @include('frontend.components.icon', ['name' => 'check-circle', 'class' => 'h-3.5 w-3.5'])
                            {{ __('frontend.enrolled') }}
                        </span>
                    @endif
                </div>

            <h1 class="mt-4 text-3xl font-black leading-tight tracking-tight text-slate-900 sm:text-4xl">{{ $name }}</h1>
            @if ($shortDescription)
                <p class="mt-3 max-w-3xl text-base leading-7 text-slate-600">{{ $shortDescription }}</p>
            @endif

            <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
                @if ((float) $course->rating_avg > 0)
                    <span class="inline-flex items-center gap-2">
                        @include('frontend.components.rating', ['rating' => (float) $course->rating_avg, 'count' => (int) $course->rating_count])
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5">
                    @include('frontend.components.icon', ['name' => 'users', 'class' => 'h-4 w-4 text-brand-600'])
                    {{ number_format((int) $course->enrollment_count) }} {{ __('frontend.students') }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    @include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-4 w-4 text-brand-600'])
                    {{ lms_duration((int) $course->duration_minutes) }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    @include('frontend.components.icon', ['name' => 'globe', 'class' => 'h-4 w-4 text-brand-600'])
                    {{ strtoupper((string) $course->language) }}
                </span>
                @if ($instructorName)
                    <span class="inline-flex items-center gap-1.5">
                        @include('frontend.components.icon', ['name' => 'user', 'class' => 'h-4 w-4 text-brand-600'])
                        {{ __('frontend.by_instructor', ['name' => $instructorName]) }}
                    </span>
                @endif
            </div>
            </div>
        </header>

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-10">
                @if ($video && ! empty($video['src']))
                    <section class="card-surface overflow-hidden p-3" aria-label="{{ __('frontend.course_intro_video') }}">
                        <div class="aspect-video overflow-hidden rounded-2xl bg-slate-900">
                            @if (($video['type'] ?? null) === 'video')
                                <video controls preload="metadata" class="h-full w-full" poster="{{ $thumbnail }}">
                                    <source src="{{ $video['src'] }}">
                                    {{ __('frontend.video_not_supported') }}
                                </video>
                            @else
                                <iframe
                                    src="{{ $video['src'] }}"
                                    title="{{ __('frontend.course_intro_video') }}"
                                    class="h-full w-full"
                                    loading="lazy"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen
                                ></iframe>
                            @endif
                        </div>
                    </section>
                @endif

                <div class="relative" data-course-tabs data-can-scroll-left="false" data-can-scroll-right="true">
                    <nav data-course-tablist class="card-surface flex gap-1 overflow-x-auto scroll-smooth p-1.5 pr-12 text-sm [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="{{ __('frontend.course_details') }}">
                        <a href="#overview" data-course-tab data-tab-target="overview" aria-current="true" class="course-tab shrink-0 rounded-xl px-3.5 py-2 font-semibold text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ __('frontend.course_overview') }}</a>
                        <a href="#curriculum" data-course-tab data-tab-target="curriculum" class="course-tab shrink-0 rounded-xl px-3.5 py-2 font-semibold text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ __('frontend.curriculum') }}</a>
                        <a href="#instructor" data-course-tab data-tab-target="instructor" class="course-tab shrink-0 rounded-xl px-3.5 py-2 font-semibold text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ __('frontend.course_instructor') }}</a>
                        <a href="#reviews" data-course-tab data-tab-target="reviews" class="course-tab shrink-0 rounded-xl px-3.5 py-2 font-semibold text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ __('frontend.course_reviews') }} ({{ (int) $course->rating_count }})</a>
                        <a href="#qa" data-course-tab data-tab-target="qa" class="course-tab shrink-0 rounded-xl px-3.5 py-2 font-semibold text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ __('frontend.course_qa') }}</a>
                    </nav>
                    <span class="course-tab-fade-left pointer-events-none absolute inset-y-1.5 left-0 w-14 rounded-l-2xl bg-gradient-to-r from-white via-white/85 to-transparent" aria-hidden="true"></span>
                    <span class="course-tab-fade-right pointer-events-none absolute inset-y-1.5 right-0 w-14 rounded-r-2xl bg-gradient-to-l from-white via-white/85 to-transparent" aria-hidden="true"></span>
                    <button type="button" data-course-tabs-prev class="course-tab-prev absolute left-2 top-1/2 h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-brand-50 hover:text-brand-700" aria-label="{{ __('frontend.course_tabs_scroll_left') }}">
                        @include('frontend.components.icon', ['name' => 'chevron-left', 'class' => 'h-4 w-4'])
                    </button>
                    <button type="button" data-course-tabs-next class="course-tab-next absolute right-2 top-1/2 h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-brand-50 hover:text-brand-700" aria-label="{{ __('frontend.course_tabs_scroll_right') }}">
                        @include('frontend.components.icon', ['name' => 'chevron-right', 'class' => 'h-4 w-4'])
                    </button>
                </div>

                <section id="overview" class="card-surface scroll-mt-28 p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.course_overview') }}</h2>
                    @if ($safeDescription)
                        <div class="article-content mt-4">{!! $safeDescription !!}</div>
                    @endif

                    @if (count($objectives) > 0)
                        <div class="mt-8">
                            <h3 class="text-base font-bold text-slate-900">{{ __('frontend.what_you_will_learn') }}</h3>
                            <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                                @foreach ($objectives as $objective)
                                    @php
                                        $objectiveText = is_array($objective) ? ($objective['text'] ?? $objective['title'] ?? '') : (string) $objective;
                                    @endphp
                                    @if ($objectiveText !== '')
                                        <li class="flex items-start gap-2.5 text-sm leading-6 text-slate-600">
                                            <span class="mt-1 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                                                @include('frontend.components.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                                            </span>
                                            <span>{{ $objectiveText }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-8 grid gap-6 border-t border-slate-100 pt-6 sm:grid-cols-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ __('frontend.requirements') }}</h3>
                            @if ($course->requirements)
                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $course->requirements }}</p>
                            @else
                                <p class="mt-2 text-sm leading-6 text-slate-500">{{ __('frontend.requirements_empty') }}</p>
                            @endif
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ __('frontend.target_audience') }}</h3>
                            @if ($course->audience)
                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $course->audience }}</p>
                            @else
                                <p class="mt-2 text-sm leading-6 text-slate-500">{{ __('frontend.course_meta_description_default') }}</p>
                            @endif
                        </div>
                    </div>
                </section>

                <section id="curriculum" class="scroll-mt-28 space-y-4">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.curriculum') }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ trans_choice('frontend.chapters_count', $chaptersCount) }} · {{ trans_choice('frontend.lessons_count', (int) $lessonsCount) }}</p>
                        </div>
                        @if ($hasAccess && $hasLearnRoute)
                            <a href="{{ \App\Support\Lms\PublicRoute::url('student.learn', ['course' => $course->getKey()], 'student/courses/'.$course->getKey().'/learn') }}" class="btn-primary !py-2 !text-xs">
                                @include('frontend.components.icon', ['name' => 'play', 'class' => 'h-3.5 w-3.5'])
                                {{ __('frontend.start_learning') }}
                            </a>
                        @endif
                    </div>

                    @if ($chaptersCount === 0)
                        <div class="card-surface px-5 py-8 text-center text-sm text-slate-500">{{ __('frontend.course_no_curriculum') }}</div>
                    @else
                        @foreach ($chapters as $chapter)
                            @php
                                $chapterLessons = $chapter->lessons;
                                $chapterMinutes = (int) round($chapterLessons->sum('duration_seconds') / 60);
                            @endphp
                            <details class="card-surface group overflow-hidden" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 hover:bg-brand-50/50">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-slate-900">{{ $loop->iteration }}. {{ $chapter->displayTitle() }}</span>
                                        @if ($chapter->displayDescription())
                                            <span class="mt-0.5 block text-xs text-slate-500">{{ $chapter->displayDescription() }}</span>
                                        @endif
                                    </span>
                                    <span class="flex shrink-0 items-center gap-3 text-xs font-medium text-slate-500">
                                        {{ trans_choice('frontend.lessons_in_chapter', $chapterLessons->count()) }}
                                        @if ($chapterMinutes > 0)
                                            · {{ lms_duration($chapterMinutes) }}
                                        @endif
                                        @include('frontend.components.icon', ['name' => 'chevron-down', 'class' => 'h-4 w-4 transition-transform group-open:rotate-180'])
                                    </span>
                                </summary>

                                @if ($chapterLessons->isEmpty())
                                    <p class="border-t border-slate-100 px-5 py-4 text-sm text-slate-500">{{ __('frontend.no_lessons_yet') }}</p>
                                @else
                                    <ul class="divide-y divide-slate-100 border-t border-slate-100">
                                        @foreach ($chapterLessons as $lesson)
                                            @php
                                                $lessonType = $lessonTypes[$lesson->type] ?? $lessonTypes['video'];
                                                $isUnlocked = false;
                                                if ($hasAccess && auth('web')->check()) {
                                                    try {
                                                        $isUnlocked = $lesson->isAvailableFor(auth('web')->user());
                                                    } catch (\Throwable) {
                                                        $isUnlocked = true;
                                                    }
                                                }
                                                $lessonMinutes = (int) round($lesson->duration_seconds / 60);
                                                $learnUrl = ($isUnlocked && $hasLearnRoute)
                                                    ? \App\Support\Lms\PublicRoute::url('student.learn', ['course' => $course->getKey(), 'lesson' => $lesson->getKey()], 'student/courses/'.$course->getKey().'/learn/'.$lesson->getKey())
                                                    : null;
                                            @endphp
                                            <li class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-500">
                                                    @include('frontend.components.icon', ['name' => $lessonType['icon'], 'class' => 'h-4 w-4'])
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    @if ($learnUrl)
                                                        <a href="{{ $learnUrl }}" class="font-medium text-slate-700 hover:text-brand-700">{{ $lesson->displayTitle() }}</a>
                                                    @else
                                                        <span class="font-medium text-slate-700">{{ $lesson->displayTitle() }}</span>
                                                    @endif
                                                    @if ($lesson->isPreview())
                                                        <span class="ml-1.5 chip bg-brand-50 text-brand-700">{{ __('frontend.free_preview') }}</span>
                                                    @endif
                                                </span>
                                                <span class="flex shrink-0 items-center gap-2 text-xs text-slate-400">
                                                    @if ($lessonMinutes > 0)
                                                        <span>{{ lms_duration($lessonMinutes) }}</span>
                                                    @endif
                                                    @if ($isUnlocked)
                                                        <span class="inline-flex items-center gap-1 font-semibold text-emerald-600" title="{{ __('frontend.unlocked') }}">
                                                            @include('frontend.components.icon', ['name' => 'unlock', 'class' => 'h-4 w-4'])
                                                            <span class="sr-only">{{ __('frontend.unlocked') }}</span>
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 font-semibold text-slate-400" title="{{ $lesson->isPreview() ? __('frontend.free_preview') : __('frontend.locked') }}">
                                                            @include('frontend.components.icon', ['name' => $lesson->isPreview() ? 'play-circle' : 'lock', 'class' => 'h-4 w-4'])
                                                            <span class="sr-only">{{ $lesson->isPreview() ? __('frontend.free_preview') : __('frontend.locked') }}</span>
                                                        </span>
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                        @endforeach
                    @endif
                </section>

                <section id="instructor" class="scroll-mt-28 card-surface p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.about_instructor') }}</h2>

                    @if ($instructor)
                        <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-start">
                            <img
                                src="{{ $profile?->avatarUrl(\App\Support\ThemeMedia::asset('instructor-placeholder.svg')) ?? \App\Support\ThemeMedia::asset('instructor-placeholder.svg') }}"
                                alt="{{ __('frontend.instructor_avatar_alt') }}: {{ $instructorName }}"
                                class="h-16 w-16 shrink-0 rounded-2xl border-2 border-white object-cover shadow-md shadow-brand-900/10"
                                loading="lazy"
                            >
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">{{ $instructorName }}</h3>
                                    @if ($profile?->isApproved())
                                        <span class="inline-flex items-center gap-1 chip bg-brand-50 text-brand-700">
                                            @include('frontend.components.icon', ['name' => 'check-circle', 'class' => 'h-3.5 w-3.5'])
                                            {{ __('frontend.instructor_verified') }}
                                        </span>
                                    @endif
                                </div>
                                @if ($profile?->headline)
                                    <p class="mt-0.5 text-sm text-slate-500">{{ $profile->headline }}</p>
                                @endif
                                @if ($profile?->bio)
                                    <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $profile->bio }}</p>
                                @endif
                                @if ($profile?->expertise)
                                    <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('frontend.instructor_expertise') }}</p>
                                    <p class="mt-1 text-sm text-slate-600">{{ $profile->expertise }}</p>
                                @endif
                                <div class="mt-4 flex flex-wrap items-center gap-3">
                                    @if ($instructorUrl)
                                        <a href="{{ $instructorUrl }}" class="btn-secondary !py-2 !text-xs">
                                            {{ __('frontend.view_instructor') }}
                                            @include('frontend.components.icon', ['name' => 'arrow-right', 'class' => 'h-3.5 w-3.5'])
                                        </a>
                                    @endif
                                    @if ($profile && (float) $profile->rating_avg > 0)
                                        @include('frontend.components.rating', ['rating' => (float) $profile->rating_avg, 'count' => (int) $profile->rating_count])
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="mt-3 text-sm text-slate-500">{{ __('frontend.instructor_profile') }}</p>
                    @endif

                    @if ($course->coInstructors->isNotEmpty())
                        <div class="mt-6 border-t border-slate-100 pt-5">
                            <h3 class="text-sm font-bold text-slate-900">{{ __('frontend.co_instructors') }}</h3>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach ($course->coInstructors as $co)
                                    @php
                                        $coProfile = $coInstructorProfiles[$co->id] ?? null;
                                        $coName = $coProfile?->displayName() ?: $co->name;
                                    @endphp
                                    <div class="flex items-center gap-3 rounded-2xl border border-slate-100 bg-surface/60 p-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-accent-500 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr((string) $coName, 0, 1)) }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-semibold text-slate-800">{{ $coName }}</span>
                                            @if ($coProfile?->isApproved())
                                                <a href="{{ \App\Support\Lms\PublicRoute::url('instructors.show', ['slug' => $coProfile->slug], 'instructors/'.$coProfile->slug) }}" class="inline-flex min-h-6 items-center text-xs text-brand-600 hover:text-brand-700">{{ __('frontend.view_profile') }}</a>
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <section id="reviews" class="scroll-mt-28 space-y-5">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.course_reviews') }}</h2>
                        <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ __('frontend.write_review_hint') }}</p>
                    </div>

                    <div class="card-surface grid gap-6 p-6 sm:grid-cols-[12rem_minmax(0,1fr)] sm:p-8">
                        <div class="text-center sm:text-left">
                            <p class="text-4xl font-black tracking-tight text-slate-900">{{ number_format((float) $course->rating_avg, 1) }}</p>
                            <div class="mt-1 flex justify-center sm:justify-start">
                                @include('frontend.components.rating', ['rating' => (float) $course->rating_avg, 'count' => null, 'showValue' => false])
                            </div>
                            <p class="mt-1.5 text-xs text-slate-500">{{ trans_choice('frontend.based_on_reviews', $reviewTotal) }}</p>
                        </div>

                        <div class="space-y-2" role="group" aria-label="{{ __('frontend.review_distribution') }}">
                            @for ($star = 5; $star >= 1; $star--)
                                @php
                                    $count = (int) ($distribution[$star] ?? $distribution[(string) $star] ?? 0);
                                    $percent = $reviewTotal > 0 ? (int) round(($count / $reviewTotal) * 100) : 0;
                                @endphp
                                <div class="flex items-center gap-3 text-xs">
                                    <span class="flex w-12 shrink-0 items-center gap-1 font-medium text-slate-600">
                                        {{ $star }}
                                        @include('frontend.components.icon', ['name' => 'star', 'class' => 'h-3 w-3 text-amber-400'])
                                    </span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                        <span class="block h-full rounded-full bg-amber-400" style="width: {{ $percent }}%"></span>
                                    </span>
                                    <span class="w-9 shrink-0 text-right text-slate-400">{{ $count }}</span>
                                </div>
                            @endfor
                        </div>
                    </div>

                    <form method="get" action="{{ $canonical }}#reviews" class="card-surface flex flex-wrap items-end gap-3 p-4">
                        <div class="min-w-36 flex-1">
                            <label for="review-rating-filter" class="field-label">{{ __('frontend.filter_rating') }}</label>
                            <select id="review-rating-filter" name="review_rating" class="input-field">
                                <option value="">{{ __('frontend.review_filter_all') }}</option>
                                @foreach ([5, 4, 3, 2, 1] as $star)
                                    <option value="{{ $star }}" @selected($reviewRating === (string) $star)>{{ $star }} ★</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-36 flex-1">
                            <label for="review-sort" class="field-label">{{ __('frontend.filter_sort') }}</label>
                            <select id="review-sort" name="review_sort" class="input-field">
                                @foreach (['newest' => __('frontend.review_sort_newest'), 'oldest' => __('frontend.review_sort_oldest'), 'highest' => __('frontend.review_sort_highest'), 'lowest' => __('frontend.review_sort_lowest')] as $value => $label)
                                    <option value="{{ $value }}" @selected($reviewSort === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-secondary">{{ __('frontend.apply_filters') }}</button>
                    </form>

                    @if ($reviewsTotal === 0)
                        <div class="card-surface px-5 py-8 text-center text-sm text-slate-500">{{ __('frontend.course_no_reviews') }}</div>
                    @else
                        <ul class="space-y-4">
                            @foreach ($reviews as $review)
                                @php
                                    $reviewerName = $review->user?->name ?? __('frontend.student');
                                @endphp
                                <li class="card-surface p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-accent-500 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr((string) $reviewerName, 0, 1)) }}</span>
                                            <div>
                                                <p class="text-sm font-semibold text-slate-900">{{ $reviewerName }}</p>
                                                <p class="mt-0.5 flex items-center gap-2 text-xs text-slate-400">
                                                    @include('frontend.components.rating', ['rating' => (float) $review->rating, 'count' => null, 'showValue' => false])
                                                    @if ($review->is_verified)
                                                        <span class="chip bg-emerald-50 text-emerald-700">{{ __('frontend.verified_student') }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <time class="text-xs text-slate-400" datetime="{{ $review->created_at?->toIso8601String() }}">{{ $review->created_at?->format('M j, Y') }}</time>
                                    </div>
                                    @if ($review->title)
                                        <h3 class="mt-3 text-sm font-bold text-slate-900">{{ $review->title }}</h3>
                                    @endif
                                    @if ($review->comment)
                                        <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $review->comment }}</p>
                                    @endif
                                    @if ($review->instructor_reply)
                                        <div class="mt-3 rounded-xl border-l-4 border-brand-300 bg-brand-50/60 px-4 py-3">
                                            <p class="text-xs font-bold uppercase tracking-wider text-brand-700">{{ __('frontend.instructor_reply') }}</p>
                                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $review->instructor_reply }}</p>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @include('frontend.components.pagination', ['paginator' => $reviews])
                    @endif
                </section>

                <section id="qa" class="scroll-mt-28 card-surface p-6 sm:p-8">
                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ __('frontend.questions_answers') }}</h2>
                    @if ($questions->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">{{ __('frontend.no_questions_yet') }}</p>
                    @else
                        <ul class="mt-5 space-y-5">
                            @foreach ($questions as $question)
                                @php
                                    $asker = $question->user?->name ?? __('frontend.student');
                                @endphp
                                <li class="border-b border-slate-100 pb-5 last:border-b-0 last:pb-0">
                                    <p class="text-sm font-semibold text-slate-900">{{ $question->title ?: mb_substr((string) $question->body, 0, 80) }}</p>
                                    @if ($question->title && $question->body)
                                        <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $question->body }}</p>
                                    @endif
                                    <p class="mt-1.5 text-xs text-slate-400">{{ __('frontend.asked_by', ['name' => $asker]) }}</p>

                                    @if ($question->answers->isNotEmpty())
                                        <ul class="mt-3 space-y-2">
                                            @foreach ($question->answers as $answer)
                                                @php
                                                    $answerer = $answer->user?->name ?? __('frontend.instructor');
                                                @endphp
                                                <li class="rounded-xl bg-surface/70 px-4 py-3">
                                                    <p class="flex flex-wrap items-center gap-2 text-xs font-semibold text-brand-700">
                                                        {{ __('frontend.answered_by', ['name' => $answerer]) }}
                                                        @if ($answer->is_accepted || (string) $question->accepted_answer_id === (string) $answer->getKey())
                                                            <span class="chip bg-emerald-50 text-emerald-700">{{ __('frontend.instructor_reply') }}</span>
                                                        @endif
                                                    </p>
                                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $answer->body }}</p>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            <aside class="space-y-5">
                <div class="card-surface sticky top-28 overflow-hidden">
                    @if (! $video)
                        <div class="aspect-video overflow-hidden bg-brand-50">
                            <img src="{{ $cover ?? $thumbnail }}" alt="{{ $name }}" class="h-full w-full object-cover">
                        </div>
                    @endif
                    <div class="space-y-4 p-5">
                        <div class="flex flex-wrap items-baseline gap-2">
                            @if ($isFree)
                                <span class="text-2xl font-black tracking-tight text-emerald-600">{{ __('frontend.free') }}</span>
                            @else
                                <span class="text-2xl font-black tracking-tight text-slate-900">{{ lms_money($effective) }}</span>
                                @if ($list > $effective)
                                    <span class="text-sm font-medium text-slate-400 line-through"><span class="sr-only">{{ __('frontend.original_price') }}: </span>{{ lms_money($list) }}</span>
                                    <span class="chip bg-rose-50 text-rose-600">{{ __('frontend.discount_off', ['percent' => $discount]) }}</span>
                                @endif
                            @endif
                        </div>

                        @if ($course->isOnSale() && $course->sale_ends_at && $course->sale_ends_at->isFuture())
                            <p class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600">
                                @include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-3.5 w-3.5'])
                                {{ __('frontend.sale_ends', ['date' => $course->sale_ends_at->format('M j, Y')]) }}
                            </p>
                        @endif

                        @if ($hasAccess)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5">
                                <p class="flex items-center gap-2 text-sm font-bold text-emerald-800">
                                    @include('frontend.components.icon', ['name' => 'check-circle', 'class' => 'h-4 w-4'])
                                    {{ __('frontend.enrolled') }}
                                </p>
                                @if (! empty($progress))
                                    <div class="mt-2.5">
                                        <div class="flex items-center justify-between text-xs font-semibold text-emerald-800">
                                            <span>{{ __('frontend.progress') }}</span>
                                            <span>{{ number_format((float) $progress['percent'], 0) }}%</span>
                                        </div>
                                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-emerald-100">
                                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, max(0, (float) $progress['percent'])) }}%"></div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if ($hasLearnRoute)
                                <a href="{{ \App\Support\Lms\PublicRoute::url('student.learn', ['course' => $course->getKey()], 'student/courses/'.$course->getKey().'/learn') }}" class="btn-primary w-full">
                                    @include('frontend.components.icon', ['name' => 'play', 'class' => 'h-4 w-4'])
                                    {{ ! empty($progress) ? __('frontend.continue_learning') : __('frontend.start_learning') }}
                                </a>
                            @else
                                <a href="{{ \App\Support\Lms\PublicRoute::url('student.courses.index', [], 'student/courses') }}" class="btn-primary w-full">{{ __('frontend.go_to_course') }}</a>
                            @endif
                        @else
                            @if ($hasCartRoute)
                                <form method="POST" action="{{ \App\Support\Lms\PublicRoute::url('cart.items.store') }}" class="space-y-2.5">
                                    @csrf
                                    <input type="hidden" name="item_type" value="course">
                                    <input type="hidden" name="item_id" value="{{ $course->getKey() }}">
                                    <button type="submit" class="btn-primary w-full" name="buy_now" value="1">
                                        @include('frontend.components.icon', ['name' => 'shopping-cart', 'class' => 'h-4 w-4'])
                                        {{ $isFree ? __('frontend.enroll_now') : __('frontend.buy_now') }}
                                    </button>
                                    <button type="submit" class="btn-secondary w-full">
                                        {{ __('frontend.add_to_cart') }}
                                    </button>
                                </form>
                            @else
                                <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-center text-sm text-slate-500">{{ __('frontend.cart_unavailable') }}</p>
                                <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-secondary w-full">{{ __('frontend.back_to_courses') }}</a>
                            @endif

                            @if ($hasWishlistRoute)
                                <form method="POST" action="{{ \App\Support\Lms\PublicRoute::url('student.wishlist.toggle', ['course' => $course->getKey()], 'student/wishlist/'.$course->getKey()) }}">
                                    @csrf
                                    <input type="hidden" name="course_id" value="{{ $course->getKey() }}">
                                    <button type="submit" class="btn-secondary w-full">
                                        @include('frontend.components.icon', ['name' => 'heart', 'class' => 'h-4 w-4'])
                                        {{ __('frontend.add_to_wishlist') }}
                                    </button>
                                </form>
                            @endif

                            <p class="text-center text-xs text-slate-500">{{ __('frontend.course_coupon_note') }}</p>
                        @endif

                        <dl class="space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                            <div>
                                <dt class="sr-only">{{ __('frontend.duration') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'clock', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ lms_duration((int) $course->duration_minutes) }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="sr-only">{{ __('frontend.lessons') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'book-open', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ trans_choice('frontend.lessons_count', (int) $lessonsCount) }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="sr-only">{{ __('frontend.level') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'bar-chart', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ $levelLabel }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="sr-only">{{ __('frontend.language') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'globe', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ strtoupper((string) $course->language) }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="sr-only">{{ __('frontend.students') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'users', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ number_format((int) $course->enrollment_count) }} {{ __('frontend.students') }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="sr-only">{{ __('frontend.certificate') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'award', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ __('frontend.certificate_included') }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="sr-only">{{ __('frontend.lifetime_access') }}</dt>
                                <dd class="flex items-center gap-2.5 text-slate-600">
                                    <span class="text-slate-400">@include('frontend.components.icon', ['name' => 'unlock', 'class' => 'h-4 w-4'])</span>
                                    <span>{{ $accessLabel }}</span>
                                </dd>
                            </div>
                        </dl>

                        <div class="rounded-xl bg-surface/80 p-3.5">
                            <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-700">
                                @include('frontend.components.icon', ['name' => 'shield', 'class' => 'h-4 w-4 text-brand-600'])
                                {{ __('frontend.refund_policy') }}
                            </p>
                            <p class="mt-1.5 text-xs leading-5 text-slate-500">{{ $refundPolicy }}</p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        @if ($relatedCourses->isNotEmpty())
            <section class="mt-14 space-y-6">
                @include('frontend.components.section-heading', [
                    'sectionEyebrow' => __('frontend.courses'),
                    'sectionTitle' => __('frontend.related_courses'),
                    'sectionDescription' => null,
                    'sectionActionUrl' => \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses'),
                    'sectionActionLabel' => __('frontend.block_view_all_courses'),
                ])
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($relatedCourses as $related)
                        @include('frontend.components.course-card', ['course' => $related])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
