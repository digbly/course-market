@extends('frontend.portal-layout', ['portalArea' => 'student'])

@section('title', $title)

@section('content')
    @php
        $user = auth()->user();
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20';
        $typeLabels = [];
        foreach (['video', 'text', 'pdf', 'audio', 'live', 'quiz', 'assignment', 'external_link'] as $t) {
            $typeLabels[$t] = __('lms_learning.student.learn.'.$t);
        }
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ lms_route('student.courses.show', ['course' => $course->id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
            ← {{ $course->displayName() }}
        </a>
        <div class="flex items-center gap-2">
            <div class="h-2 w-32 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, max(0, $state['percent'])) }}%"></div>
            </div>
            <span class="text-xs font-medium text-slate-600">{{ number_format($state['percent'], 0) }}%</span>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:sticky lg:top-24">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_learning.student.learn.course_content') }}</h2>

            <div class="space-y-4">
                @foreach ($chapters as $chapter)
                    @if ($chapter->lessons->isNotEmpty())
                        <div>
                            <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $chapter->displayTitle() }}</p>
                            <ul class="space-y-1">
                                @foreach ($chapter->lessons as $sidebarLesson)
                                    @php
                                        $sid = (string) $sidebarLesson->getKey();
                                        $isCurrent = $current !== null && (string) $current->getKey() === $sid;
                                        $isDone = $completedMap[$sid] ?? false;
                                        $available = $sidebarLesson->isAvailableFor($user) || $ownsCourse;
                                    @endphp
                                    <li>
                                        @if ($available)
                                            <a
                                                href="{{ lms_route('student.learn', ['course' => $course->id, 'lesson' => $sidebarLesson->id]) }}"
                                                class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ $isCurrent ? 'bg-indigo-50 font-medium text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}"
                                            >
                                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] {{ $isDone ? 'bg-emerald-100 text-emerald-700' : 'border border-slate-300' }}">{{ $isDone ? '✓' : '' }}</span>
                                                <span class="min-w-0 flex-1 truncate">{{ $sidebarLesson->displayTitle() }}</span>
                                                <span class="shrink-0 text-[10px] text-slate-400">{{ $typeLabels[$sidebarLesson->type] ?? $sidebarLesson->type }}</span>
                                            </a>
                                        @else
                                            <div class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-400">
                                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-200 text-[10px]">🔒</span>
                                                <span class="min-w-0 flex-1 truncate">{{ $sidebarLesson->displayTitle() }}</span>
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach

                @if ($looseLessons->isNotEmpty())
                    <ul class="space-y-1">
                        @foreach ($looseLessons as $sidebarLesson)
                            @php
                                $sid = (string) $sidebarLesson->getKey();
                                $isCurrent = $current !== null && (string) $current->getKey() === $sid;
                                $isDone = $completedMap[$sid] ?? false;
                                $available = $sidebarLesson->isAvailableFor($user) || $ownsCourse;
                            @endphp
                            <li>
                                @if ($available)
                                    <a
                                        href="{{ lms_route('student.learn', ['course' => $course->id, 'lesson' => $sidebarLesson->id]) }}"
                                        class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm {{ $isCurrent ? 'bg-indigo-50 font-medium text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}"
                                    >
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] {{ $isDone ? 'bg-emerald-100 text-emerald-700' : 'border border-slate-300' }}">{{ $isDone ? '✓' : '' }}</span>
                                        <span class="min-w-0 flex-1 truncate">{{ $sidebarLesson->displayTitle() }}</span>
                                        <span class="shrink-0 text-[10px] text-slate-400">{{ $typeLabels[$sidebarLesson->type] ?? $sidebarLesson->type }}</span>
                                    </a>
                                @else
                                    <div class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-400">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-slate-200 text-[10px]">🔒</span>
                                        <span class="min-w-0 flex-1 truncate">{{ $sidebarLesson->displayTitle() }}</span>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($allLessons->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.no_lessons') }}</p>
                @endif
            </div>
        </aside>

        <main class="min-w-0 space-y-6">
            @if ($current === null)
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
                    {{ __('lms_learning.student.learn.no_lesson_selected') }}
                </div>
            @else
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            @if ($current->chapter)
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $current->chapter->displayTitle() }}</p>
                            @endif
                            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-900">{{ $current->displayTitle() }}</h1>
                            @if ($current->displayDescription())
                                <p class="mt-1 text-sm text-slate-500">{{ $current->displayDescription() }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">{{ $typeLabels[$current->type] ?? $current->type }}</span>
                            @if (($completedMap[(string) $current->getKey()] ?? false) || $lessonProgress?->isCompleted())
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">{{ __('lms_learning.student.learn.completed') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5">
                        @switch($current->type)
                            @case('video')
                                @if ($videoUrl)
                                    <div
                                        class="overflow-hidden rounded-xl bg-slate-900 p-2"
                                        x-data="{
                                            current: @js($resumeSeconds),
                                            duration: @js($durationSeconds),
                                            saved: @js($resumeSeconds),
                                            threshold: @js((float) $threshold),
                                            progressUrl: @js(lms_route('student.lessons.progress', ['lesson' => $current->id])),
                                            lastSent: 0,
                                            completed: @js((bool) ($lessonProgress?->isCompleted() ?? false)),
                                            init() {
                                                this.$nextTick(() => {
                                                    const media = this.$refs.media;
                                                    if (! media) return;
                                                    media.addEventListener('loadedmetadata', () => {
                                                        if ((! this.duration || this.duration <= 0) && media.duration && isFinite(media.duration)) { this.duration = Math.floor(media.duration); }
                                                        if (this.saved > 3 && (! this.duration || this.saved < this.duration - 5)) {
                                                            try { media.currentTime = this.saved; } catch (e) {}
                                                        }
                                                    });
                                                    media.addEventListener('timeupdate', () => {
                                                        this.current = Math.floor(media.currentTime);
                                                        if (this.current - this.lastSent >= 10) {
                                                            this.lastSent = this.current;
                                                            this.save(false);
                                                        }
                                                    });
                                                    media.addEventListener('ended', () => { this.save(false); });
                                                    media.addEventListener('pause', () => { if (this.current > 0) this.save(false); });
                                                });
                                            },
                                            save(completed) {
                                                const media = this.$refs.media;
                                                const body = {
                                                    current_time: media ? Math.floor(media.currentTime) : this.current,
                                                    duration: this.duration || (media && isFinite(media.duration) ? Math.floor(media.duration) : 0),
                                                    completed: completed
                                                };
                                                const token = document.querySelector('meta[name=csrf-token]')?.content || '';
                                                fetch(this.progressUrl, {
                                                    method: 'POST',
                                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                                                    credentials: 'same-origin',
                                                    keepalive: true,
                                                    body: JSON.stringify(body)
                                                }).catch(() => {});
                                            }
                                        }"
                                    >
                                        <video x-ref="media" src="{{ $videoUrl }}" controls preload="metadata" playsinline class="aspect-video w-full rounded-lg bg-black"></video>
                                    </div>
                                    <p class="mt-2 text-xs text-slate-500">{{ __('lms_learning.student.learn.video_help') }}</p>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('audio')
                                @if ($audioUrl)
                                    <div
                                        class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                                        x-data="{
                                            current: @js($resumeSeconds),
                                            duration: @js($durationSeconds),
                                            saved: @js($resumeSeconds),
                                            progressUrl: @js(lms_route('student.lessons.progress', ['lesson' => $current->id])),
                                            lastSent: 0,
                                            init() {
                                                this.$nextTick(() => {
                                                    const media = this.$refs.media;
                                                    if (! media) return;
                                                    media.addEventListener('loadedmetadata', () => {
                                                        if ((! this.duration || this.duration <= 0) && media.duration && isFinite(media.duration)) { this.duration = Math.floor(media.duration); }
                                                        if (this.saved > 3 && (! this.duration || this.saved < this.duration - 5)) {
                                                            try { media.currentTime = this.saved; } catch (e) {}
                                                        }
                                                    });
                                                    media.addEventListener('timeupdate', () => {
                                                        this.current = Math.floor(media.currentTime);
                                                        if (this.current - this.lastSent >= 10) { this.lastSent = this.current; this.save(false); }
                                                    });
                                                    media.addEventListener('ended', () => { this.save(false); });
                                                });
                                            },
                                            save(completed) {
                                                const media = this.$refs.media;
                                                const body = {
                                                    current_time: media ? Math.floor(media.currentTime) : this.current,
                                                    duration: this.duration || (media && isFinite(media.duration) ? Math.floor(media.duration) : 0),
                                                    completed: completed
                                                };
                                                const token = document.querySelector('meta[name=csrf-token]')?.content || '';
                                                fetch(this.progressUrl, {
                                                    method: 'POST',
                                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                                                    credentials: 'same-origin',
                                                    keepalive: true,
                                                    body: JSON.stringify(body)
                                                }).catch(() => {});
                                            }
                                        }"
                                    >
                                        <audio x-ref="media" src="{{ $audioUrl }}" controls preload="metadata" class="w-full"></audio>
                                    </div>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('text')
                                @if ($content)
                                    <div class="prose prose-slate max-w-none text-slate-700">{!! $content !!}</div>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('pdf')
                                @if ($pdfUrl)
                                    <div class="overflow-hidden rounded-xl border border-slate-200">
                                        <iframe src="{{ $pdfUrl }}" title="{{ $current->displayTitle() }}" class="h-[70vh] w-full"></iframe>
                                    </div>
                                    @if ($current->downloadable)
                                        <a href="{{ $pdfUrl }}" download class="mt-3 inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                            {{ __('lms_learning.student.learn.download') }}
                                        </a>
                                    @endif
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('external_link')
                                @if ($current->external_url)
                                    <a href="{{ $current->external_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                                        {{ __('lms_learning.student.learn.open_external') }}
                                    </a>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('quiz')
                                @if ($quiz)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <p class="font-medium text-slate-900">{{ $quiz->title }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ $quiz->description }}</p>
                                        <a href="{{ lms_route('student.quizzes.show', ['quiz' => $quiz->id]) }}" class="mt-3 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                                            {{ __('lms_learning.student.learn.start_quiz') }}
                                        </a>
                                    </div>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('assignment')
                                @if ($assignment)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <p class="font-medium text-slate-900">{{ $assignment->title }}</p>
                                        <p class="mt-1 text-sm text-slate-500">
                                            @if ($assignment->due_at)
                                                {{ __('lms_learning.student.assignments.due_at', ['date' => $assignment->due_at->format('Y-m-d H:i')]) }}
                                            @else
                                                {{ __('lms_learning.student.assignments.no_due') }}
                                            @endif
                                        </p>
                                        <a href="{{ lms_route('student.assignments.show', ['assignment' => $assignment->id]) }}" class="mt-3 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                                            {{ __('lms_learning.student.learn.open_assignment') }}
                                        </a>
                                    </div>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break

                            @case('live')
                                @if ($liveSession)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <p class="font-medium text-slate-900">{{ $liveSession->title }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ $liveSession->starts_at?->format('Y-m-d H:i') }} — {{ $liveSession->ends_at?->format('H:i') }}</p>
                                        <a href="{{ lms_route('student.live.show', ['session' => $liveSession->id]) }}" class="mt-3 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                                            {{ __('lms_learning.student.learn.join_live') }}
                                        </a>
                                    </div>
                                @else
                                    <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.content_missing') }}</p>
                                @endif
                            @break
                        @endswitch
                    </div>

                    @if (! in_array($current->type, ['quiz', 'assignment', 'live'], true))
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <div class="flex items-center gap-3">
                                <form method="POST" action="{{ lms_route('student.bookmarks.toggle', ['lesson' => $current->id]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                        {{ $bookmark ? __('lms_learning.student.learn.remove_bookmark') : __('lms_learning.student.learn.bookmark') }}
                                    </button>
                                </form>
                            </div>

                            @if (! ($completedMap[(string) $current->getKey()] ?? false) && ! $lessonProgress?->isCompleted())
                                <form method="POST" action="{{ lms_route('student.lessons.progress', ['lesson' => $current->id]) }}">
                                    @csrf
                                    <input type="hidden" name="completed" value="1">
                                    <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-500">
                                        {{ __('lms_learning.student.learn.mark_complete') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        @if ($previous)
                            <a href="{{ lms_route('student.learn', ['course' => $course->id, 'lesson' => $previous->id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">← {{ __('lms_learning.student.learn.previous') }}</a>
                        @else
                            <span></span>
                        @endif
                        @if ($next)
                            <a href="{{ lms_route('student.learn', ['course' => $course->id, 'lesson' => $next->id]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.student.learn.next') }} →</a>
                        @endif
                    </div>
                </div>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-base font-semibold text-slate-900">{{ __('lms_learning.student.learn.notes') }}</h2>
                    <form method="POST" action="{{ lms_route('student.notes.store') }}" class="mb-4 space-y-2">
                        @csrf
                        <input type="hidden" name="lesson_id" value="{{ $current->id }}">
                        <textarea name="content" rows="2" required maxlength="5000" placeholder="{{ __('lms_learning.student.learn.note_placeholder') }}" class="{{ $inputClass }}"></textarea>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="number" name="timestamp_seconds" min="0" placeholder="{{ __('lms_learning.student.notes.note_at', ['time' => '00:00']) }}" class="w-40 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.learn.save_note') }}</button>
                        </div>
                    </form>

                    @forelse ($notes as $note)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                            <p class="whitespace-pre-line text-sm text-slate-800">{{ $note->content }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                @if ($note->timestamp_seconds !== null)
                                    {{ gmdate('i:s', (int) $note->timestamp_seconds) }} ·
                                @endif
                                {{ $note->created_at?->format('Y-m-d H:i') }}
                            </p>
                            <details class="mt-2">
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600">{{ __('lms_learning.student.notes.edit') }}</summary>
                                <div class="mt-2 flex flex-wrap items-start gap-2">
                                    <form method="POST" action="{{ lms_route('student.notes.update', ['note' => $note->id]) }}" class="flex flex-1 flex-wrap gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="content" value="{{ $note->content }}" required class="{{ $inputClass }} flex-1">
                                        <button type="submit" class="rounded-xl bg-indigo-600 px-3 py-2 text-xs font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.student.notes.update') }}</button>
                                    </form>
                                    <form method="POST" action="{{ lms_route('student.notes.destroy', ['note' => $note->id]) }}" onsubmit="return confirm(@js(__('lms_learning.student.notes.delete_confirm')))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-xl border border-rose-200 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50">{{ __('lms.common.delete') }}</button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.no_notes') }}</p>
                    @endforelse
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('lms_learning.student.learn.qa') }}</h2>
                        @if ($qaIndexUrl)
                            <a href="{{ $qaIndexUrl }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('lms_learning.student.learn.ask_question') }}</a>
                        @endif
                    </div>

                    @forelse ($questions as $question)
                        <div class="border-b border-slate-100 py-3 last:border-0 last:pb-0">
                            <p class="text-sm font-medium text-slate-900">{{ $question->title ?: \Illuminate\Support\Str::limit($question->body, 80) }}</p>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $question->body }}</p>
                            @foreach ($question->answers as $answer)
                                <div class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                    <p class="whitespace-pre-line">{{ $answer->body }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.student.learn.answer_by', ['name' => $answer->user?->name ?? '—']) }}</p>
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('lms_learning.student.learn.no_questions') }}</p>
                    @endforelse
                </section>
            @endif
        </main>
    </div>
@endsection
