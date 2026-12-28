@php
    $isEdit = $lesson !== null && $lesson->exists;
    $formAction = $isEdit
        ? lms_route('instructor.lessons.update', $lesson)
        : lms_route('instructor.lessons.store', $course);
    $selectedType = old('type', $lesson?->type ?? \Modules\Lms\Models\Lesson::TYPE_TEXT);
    $selectedChapter = old('chapter_id', $lesson?->chapter_id ?? $chapterId);
    $maxSizeMb = match ($selectedType) {
        \Modules\Lms\Models\Lesson::TYPE_VIDEO => (int) config('lms.media.max_video_mb', 2048),
        \Modules\Lms\Models\Lesson::TYPE_AUDIO => (int) config('lms.media.max_audio_mb', 512),
        \Modules\Lms\Models\Lesson::TYPE_PDF => (int) config('lms.media.max_document_mb', 100),
        default => (int) config('lms.media.max_image_mb', 20),
    };
    $lessonRoute = function (string $name) {
        try {
            if (\Illuminate\Support\Facades\Route::has('frontend.'.$name) || \Illuminate\Support\Facades\Route::has('frontend.locale.'.$name)) {
                return lms_route($name);
            }
        } catch (\Throwable) {
        }

        return null;
    };
    $quizzesLink = $lessonRoute('instructor.quizzes.create');
    $assignmentsLink = $lessonRoute('instructor.assignments.create');
    $liveLink = $lessonRoute('instructor.live.create');
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="space-y-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($locales as $index => $code)
            @php
                $translation = $isEdit ? $lesson->getTranslation($code, false) : null;
                $titleValue = old('translations.'.$index.'.title', $translation?->title ?? '');
                $descriptionValue = old('translations.'.$index.'.description', $translation?->description ?? '');
                $contentValue = old('translations.'.$index.'.content', $translation?->content ?? '');
            @endphp
            <div class="space-y-3 rounded-2xl border border-slate-200 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ $code }}</p>
                <input type="hidden" name="translations[{{ $index }}][locale]" value="{{ $code }}" />
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.form_title') }}</span>
                    <input type="text" name="translations[{{ $index }}][title]" @if ($index === 0) required @endif value="{{ $titleValue }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.form_description') }}</span>
                    <textarea name="translations[{{ $index }}][description]" rows="2" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $descriptionValue }}</textarea>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.form_content') }}</span>
                    <textarea name="translations[{{ $index }}][content]" rows="4" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $contentValue }}</textarea>
                </label>
            </div>
        @endforeach
    </div>
    <p class="text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.form_content_hint') }}</p>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.type') }}</span>
            <select name="type" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                @foreach (['video', 'text', 'pdf', 'audio', 'live', 'quiz', 'assignment', 'external_link'] as $typeOption)
                    <option value="{{ $typeOption }}" @selected($selectedType === $typeOption)>{{ __('lms_catalog.status.lesson_type.'.$typeOption) }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.curriculum.chapter') }}</span>
            <select name="chapter_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <option value="">{{ __('lms_catalog.admin.courses.curriculum.no_chapter') }}</option>
                @foreach ($chapters as $chapterOption)
                    <option value="{{ $chapterOption->id }}" @selected((string) $selectedChapter === (string) $chapterOption->id)>{{ $chapterOption->displayTitle() }}</option>
                @endforeach
            </select>
        </label>

        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.duration_seconds') }}</span>
            <input type="number" name="duration_seconds" min="0" value="{{ old('duration_seconds', $lesson?->duration_seconds ?? 0) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
        </label>
    </div>

    <div class="flex flex-wrap gap-5 rounded-2xl border border-slate-200 p-4">
        @foreach ([
            'is_published' => ['label' => __('lms_catalog.instructor.curriculum.lessons.is_published'), 'default' => true],
            'is_free_preview' => ['label' => __('lms_catalog.instructor.curriculum.lessons.is_free_preview'), 'default' => false],
            'is_required' => ['label' => __('lms_catalog.instructor.curriculum.lessons.is_required'), 'default' => true],
            'downloadable' => ['label' => __('lms_catalog.instructor.curriculum.lessons.downloadable'), 'default' => false],
        ] as $flagKey => $flag)
            <div>
                <input type="hidden" name="{{ $flagKey }}" value="0" />
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="{{ $flagKey }}" value="1" @checked(old($flagKey, $lesson?->{$flagKey} ?? $flag['default'])) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30" />
                    <span>{{ $flag['label'] }}</span>
                </label>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl border border-slate-200 p-4">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.unlock_type') }}</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.unlock_type') }}</span>
                <select name="unlock_type" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    @foreach (['immediate', 'days_after', 'date', 'after_previous', 'combined'] as $unlockOption)
                        <option value="{{ $unlockOption }}" @selected(old('unlock_type', $lesson?->unlock_type ?? 'immediate') === $unlockOption)>{{ __('lms_catalog.status.unlock_type.'.$unlockOption) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.unlock_days') }}</span>
                <input type="number" name="unlock_days" min="0" value="{{ old('unlock_days', $lesson?->unlock_days) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none" />
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.unlock_at') }}</span>
                <input type="datetime-local" name="unlock_at" value="{{ old('unlock_at', $lesson?->unlock_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none" />
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.unlock_after_lesson') }}</span>
                <select name="unlock_after_lesson_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <option value="">{{ __('lms_catalog.instructor.curriculum.lessons.unlock_none') }}</option>
                    @foreach ($courseLessons as $otherLesson)
                        @if ($isEdit && (string) $otherLesson->id === (string) $lesson->id)
                            @continue
                        @endif
                        <option value="{{ $otherLesson->id }}" @selected((string) old('unlock_after_lesson_id', $lesson?->unlock_after_lesson_id) === (string) $otherLesson->id)>{{ $otherLesson->displayTitle() }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 p-4">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.media_select') }}</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.media_select') }}</span>
                <select name="media_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                    <option value="">{{ __('lms_catalog.instructor.curriculum.lessons.media_none') }}</option>
                    @foreach ($mediaAssets as $asset)
                        <option value="{{ $asset->id }}" @selected((string) old('media_id', $lesson?->media_id) === (string) $asset->id)>
                            {{ $asset->title }} — {{ __('lms_catalog.status.media_type.'.$asset->type) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.media_file') }}</span>
                <input type="file" name="media_file" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                <span class="mt-1 block text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.media_file_hint', ['size' => $maxSizeMb]) }}</span>
            </label>
            <label class="block sm:col-span-2">
                <span class="mb-1.5 block text-xs font-medium text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.thumbnail') }}</span>
                <input type="text" name="thumbnail_media_id" value="{{ old('thumbnail_media_id', $lesson?->thumbnail_media_id) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none" />
            </label>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.video_url') }}</span>
            <input type="url" name="video_url" maxlength="2048" value="{{ old('video_url', $lesson?->video_url) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
            <span class="mt-1 block text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.video_url_hint') }}</span>
        </label>
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.external_url') }}</span>
            <input type="url" name="external_url" maxlength="2048" value="{{ old('external_url', $lesson?->external_url) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
        </label>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.live_session') }}</span>
            <select name="live_session_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                <option value="">{{ __('lms_catalog.instructor.curriculum.lessons.live_none') }}</option>
                @foreach ($liveSessions as $session)
                    <option value="{{ $session->id }}" @selected((string) old('live_session_id', $lesson?->live_session_id) === (string) $session->id)>
                        {{ $session->title }} ({{ $session->starts_at?->format('Y-m-d H:i') }})
                    </option>
                @endforeach
            </select>
            @if ($liveSessions->isEmpty())
                <span class="mt-1 block text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.no_live_sessions') }}</span>
            @endif
            @if ($liveLink)
                <a href="{{ $liveLink }}" class="mt-1 inline-block text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_catalog.instructor.curriculum.lessons.create_live') }}</a>
            @endif
        </label>

        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.quiz') }}</span>
            <select name="quiz_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                <option value="">{{ __('lms_catalog.instructor.curriculum.lessons.quiz_none') }}</option>
                @foreach ($quizzes as $quiz)
                    <option value="{{ $quiz->id }}" @selected((string) old('quiz_id', $lesson?->quiz_id) === (string) $quiz->id)>{{ $quiz->title }}</option>
                @endforeach
            </select>
            @if ($quizzes->isEmpty())
                <span class="mt-1 block text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.no_quizzes') }}</span>
            @endif
            @if ($quizzesLink)
                <a href="{{ $quizzesLink }}" class="mt-1 inline-block text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_catalog.instructor.curriculum.lessons.create_quiz') }}</a>
            @endif
        </label>

        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.assignment') }}</span>
            <select name="assignment_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
                <option value="">{{ __('lms_catalog.instructor.curriculum.lessons.assignment_none') }}</option>
                @foreach ($assignments as $assignment)
                    <option value="{{ $assignment->id }}" @selected((string) old('assignment_id', $lesson?->assignment_id) === (string) $assignment->id)>{{ $assignment->title }}</option>
                @endforeach
            </select>
            @if ($assignments->isEmpty())
                <span class="mt-1 block text-xs text-slate-500">{{ __('lms_catalog.instructor.curriculum.lessons.no_assignments') }}</span>
            @endif
            @if ($assignmentsLink)
                <a href="{{ $assignmentsLink }}" class="mt-1 inline-block text-xs font-medium text-indigo-600 hover:underline">{{ __('lms_catalog.instructor.curriculum.lessons.create_assignment') }}</a>
            @endif
        </label>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2">
        <button type="button" onclick="this.closest('details')?.removeAttribute('open')" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.curriculum.lessons.cancel') }}</button>
        <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">{{ $submitLabel ?? __('lms_catalog.instructor.curriculum.lessons.save') }}</button>
    </div>
</form>
