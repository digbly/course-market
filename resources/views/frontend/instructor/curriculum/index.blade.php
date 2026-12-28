@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', __('lms_catalog.instructor.curriculum.title'))

@section('content')
    @php
        $chapterIds = $chapters->pluck('id')->values()->all();
        $looseLessons = $courseLessons->whereNull('chapter_id')->values();
    @endphp

    <div class="mx-auto max-w-5xl space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('lms_catalog.instructor.curriculum.title') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ __('lms_catalog.instructor.curriculum.subtitle', ['course' => $course->displayName()]) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ lms_route('instructor.courses.edit', $course) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.curriculum.back') }}</a>
                <a href="{{ lms_route('instructor.courses.preview', $course) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.preview') }}</a>
            </div>
        </header>

        <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <details>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                    <span class="text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.curriculum.chapters.add') }}</span>
                    <span class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">+</span>
                </summary>
                <div class="mt-5">
                    @include('frontend.instructor.curriculum._chapter-form', [
                        'course' => $course,
                        'chapter' => null,
                        'locales' => $locales,
                        'submitLabel' => __('lms_catalog.instructor.curriculum.chapters.add'),
                    ])
                </div>
            </details>
        </section>

        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_catalog.instructor.curriculum.chapters.title') }}</h2>
            <p class="text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.chapters.order_hint') }}</p>
        </div>

        @if ($chapters->isEmpty())
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.curriculum.chapters.empty') }}</p>
            </div>
        @endif

        @foreach ($chapters as $chapterIndex => $chapter)
            @php
                $lessonIds = $chapter->lessons->pluck('id')->values()->all();
            @endphp

            <section class="space-y-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900">{{ $chapter->displayTitle() }}</h3>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $chapter->is_published ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $chapter->is_published ? __('lms_catalog.instructor.curriculum.chapters.published') : __('lms_catalog.status.course.draft') }}
                            </span>
                            <span class="text-xs text-slate-500">{{ $chapter->lessons->count() }} {{ __('lms_catalog.admin.courses.curriculum.lessons') }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($chapterIndex > 0)
                            @php
                                $upOrder = $chapterIds;
                                [$upOrder[$chapterIndex - 1], $upOrder[$chapterIndex]] = [$upOrder[$chapterIndex], $upOrder[$chapterIndex - 1]];
                            @endphp
                            <form method="POST" action="{{ lms_route('instructor.chapters.reorder', $course) }}">
                                @csrf
                                @foreach ($upOrder as $orderedId)
                                    <input type="hidden" name="ids[]" value="{{ $orderedId }}" />
                                @endforeach
                                <button type="submit" title="{{ __('lms_catalog.instructor.curriculum.chapters.move_up') }}" aria-label="{{ __('lms_catalog.instructor.curriculum.chapters.move_up') }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">↑</button>
                            </form>
                        @endif
                        @if ($chapterIndex < count($chapterIds) - 1)
                            @php
                                $downOrder = $chapterIds;
                                [$downOrder[$chapterIndex], $downOrder[$chapterIndex + 1]] = [$downOrder[$chapterIndex + 1], $downOrder[$chapterIndex]];
                            @endphp
                            <form method="POST" action="{{ lms_route('instructor.chapters.reorder', $course) }}">
                                @csrf
                                @foreach ($downOrder as $orderedId)
                                    <input type="hidden" name="ids[]" value="{{ $orderedId }}" />
                                @endforeach
                                <button type="submit" title="{{ __('lms_catalog.instructor.curriculum.chapters.move_down') }}" aria-label="{{ __('lms_catalog.instructor.curriculum.chapters.move_down') }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">↓</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ lms_route('instructor.chapters.destroy', $chapter) }}" onsubmit="return confirm(@js(__('lms_catalog.instructor.curriculum.chapters.confirm_delete')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">{{ __('lms_catalog.instructor.curriculum.chapters.delete') }}</button>
                        </form>
                    </div>
                </div>

                <details class="rounded-2xl border border-slate-200 p-4">
                    <summary class="cursor-pointer text-sm font-medium text-indigo-600">{{ __('lms_catalog.instructor.curriculum.chapters.edit') }}</summary>
                    <div class="mt-4">
                        @include('frontend.instructor.curriculum._chapter-form', [
                            'course' => $course,
                            'chapter' => $chapter,
                            'locales' => $locales,
                            'submitLabel' => __('lms_catalog.instructor.curriculum.chapters.save'),
                        ])
                    </div>
                </details>

                <div class="space-y-2">
                    @forelse ($chapter->lessons as $lessonIndex => $lesson)
                        <div class="rounded-2xl border border-slate-200 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $lesson->displayTitle() }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ __('lms_catalog.status.lesson_type.'.$lesson->type) }}</span>
                                        @if ($lesson->is_published)
                                            <span>{{ __('lms_catalog.instructor.curriculum.lessons.is_published') }}</span>
                                        @endif
                                        @if ($lesson->is_free_preview)
                                            <span>· {{ __('lms_catalog.instructor.curriculum.lessons.is_free_preview') }}</span>
                                        @endif
                                        @if ($lesson->duration_seconds > 0)
                                            <span>· {{ gmdate('i:s', (int) $lesson->duration_seconds) }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    @if ($lessonIndex > 0)
                                        @php
                                            $upLessonOrder = $lessonIds;
                                            [$upLessonOrder[$lessonIndex - 1], $upLessonOrder[$lessonIndex]] = [$upLessonOrder[$lessonIndex], $upLessonOrder[$lessonIndex - 1]];
                                        @endphp
                                        <form method="POST" action="{{ lms_route('instructor.lessons.reorder', $course) }}">
                                            @csrf
                                            <input type="hidden" name="chapter_id" value="{{ $chapter->id }}" />
                                            @foreach ($upLessonOrder as $orderedId)
                                                <input type="hidden" name="ids[]" value="{{ $orderedId }}" />
                                            @endforeach
                                            <button type="submit" title="{{ __('lms_catalog.instructor.curriculum.lessons.move_up') }}" aria-label="{{ __('lms_catalog.instructor.curriculum.lessons.move_up') }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-50">↑</button>
                                        </form>
                                    @endif
                                    @if ($lessonIndex < count($lessonIds) - 1)
                                        @php
                                            $downLessonOrder = $lessonIds;
                                            [$downLessonOrder[$lessonIndex], $downLessonOrder[$lessonIndex + 1]] = [$downLessonOrder[$lessonIndex + 1], $downLessonOrder[$lessonIndex]];
                                        @endphp
                                        <form method="POST" action="{{ lms_route('instructor.lessons.reorder', $course) }}">
                                            @csrf
                                            <input type="hidden" name="chapter_id" value="{{ $chapter->id }}" />
                                            @foreach ($downLessonOrder as $orderedId)
                                                <input type="hidden" name="ids[]" value="{{ $orderedId }}" />
                                            @endforeach
                                            <button type="submit" title="{{ __('lms_catalog.instructor.curriculum.lessons.move_down') }}" aria-label="{{ __('lms_catalog.instructor.curriculum.lessons.move_down') }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-50">↓</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ lms_route('instructor.lessons.destroy', $lesson) }}" onsubmit="return confirm(@js(__('lms_catalog.instructor.curriculum.lessons.confirm_delete')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50">{{ __('lms_catalog.instructor.curriculum.lessons.delete') }}</button>
                                    </form>
                                </div>
                            </div>

                            <details class="mt-3">
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600">{{ __('lms_catalog.instructor.curriculum.lessons.edit') }}</summary>
                                <div class="mt-4">
                                    @include('frontend.instructor.curriculum._lesson-form', [
                                        'course' => $course,
                                        'lesson' => $lesson,
                                        'chapterId' => $chapter->id,
                                        'chapters' => $chapters,
                                        'courseLessons' => $courseLessons,
                                        'locales' => $locales,
                                        'mediaAssets' => $mediaAssets,
                                        'liveSessions' => $liveSessions,
                                        'quizzes' => $quizzes,
                                        'assignments' => $assignments,
                                        'submitLabel' => __('lms_catalog.instructor.curriculum.lessons.save'),
                                    ])
                                </div>
                            </details>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.empty') }}</p>
                    @endforelse

                    <details class="rounded-2xl border border-dashed border-slate-300 p-3">
                        <summary class="cursor-pointer text-sm font-medium text-indigo-600">{{ __('lms_catalog.instructor.curriculum.lessons.add') }}</summary>
                        <div class="mt-4">
                            @include('frontend.instructor.curriculum._lesson-form', [
                                'course' => $course,
                                'lesson' => null,
                                'chapterId' => $chapter->id,
                                'chapters' => $chapters,
                                'courseLessons' => $courseLessons,
                                'locales' => $locales,
                                'mediaAssets' => $mediaAssets,
                                'liveSessions' => $liveSessions,
                                'quizzes' => $quizzes,
                                'assignments' => $assignments,
                                'submitLabel' => __('lms_catalog.instructor.curriculum.lessons.add'),
                            ])
                        </div>
                    </details>
                </div>
            </section>
        @endforeach

        @if ($looseLessons->isNotEmpty())
            <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-lg font-semibold text-slate-900">{{ __('lms_catalog.admin.courses.curriculum.no_chapter') }}</h2>
                <div class="space-y-2">
                    @foreach ($looseLessons as $lesson)
                        <div class="rounded-2xl border border-slate-200 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $lesson->displayTitle() }}</p>
                                    <span class="mt-1 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ __('lms_catalog.status.lesson_type.'.$lesson->type) }}</span>
                                </div>
                                <form method="POST" action="{{ lms_route('instructor.lessons.destroy', $lesson) }}" onsubmit="return confirm(@js(__('lms_catalog.instructor.curriculum.lessons.confirm_delete')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50">{{ __('lms_catalog.instructor.curriculum.lessons.delete') }}</button>
                                </form>
                            </div>
                            <details class="mt-3">
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600">{{ __('lms_catalog.instructor.curriculum.lessons.edit') }}</summary>
                                <div class="mt-4">
                                    @include('frontend.instructor.curriculum._lesson-form', [
                                        'course' => $course,
                                        'lesson' => $lesson,
                                        'chapterId' => null,
                                        'chapters' => $chapters,
                                        'courseLessons' => $courseLessons,
                                        'locales' => $locales,
                                        'mediaAssets' => $mediaAssets,
                                        'liveSessions' => $liveSessions,
                                        'quizzes' => $quizzes,
                                        'assignments' => $assignments,
                                        'submitLabel' => __('lms_catalog.instructor.curriculum.lessons.save'),
                                    ])
                                </div>
                            </details>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
