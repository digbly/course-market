@extends('frontend.portal-layout', ['portalArea' => 'instructor', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.instructor_qa.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.instructor_qa.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.instructor_qa.title') }}</p>
            </div>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ lms_route('instructor.qa.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="min-w-[12rem]">
                <label for="qa-course" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_qa.course') }}</label>
                <select id="qa-course" name="course" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.instructor_qa.all') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->getKey() }}" @selected($filters['course'] === (string) $course->getKey())>{{ $course->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[10rem]">
                <label for="qa-answered" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_qa.status') }}</label>
                <select id="qa-answered" name="answered" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.instructor_qa.all') }}</option>
                    <option value="answered" @selected($filters['answered'] === 'answered')>{{ __('lms_engagement.instructor_qa.answered_only') }}</option>
                    <option value="unanswered" @selected($filters['answered'] === 'unanswered')>{{ __('lms_engagement.instructor_qa.unanswered_only') }}</option>
                </select>
            </div>
            <div class="min-w-[12rem]">
                <label for="qa-lesson" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_qa.lesson') }}</label>
                <select id="qa-lesson" name="lesson" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.instructor_qa.all') }}</option>
                    @foreach ($lessons as $lesson)
                        <option value="{{ $lesson->getKey() }}" @selected($filters['lesson'] === (string) $lesson->getKey())>{{ $lesson->displayTitle() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[14rem] flex-1">
                <label for="qa-q" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_qa.search_placeholder') }}</label>
                <input id="qa-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('lms_engagement.instructor_qa.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_engagement.instructor_qa.submit') }}
            </button>
        </form>

        <section class="space-y-4">
            @forelse ($questions as $question)
                <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $question->course?->displayName() ?? '—' }}</span>
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $question->lesson?->displayTitle() ?? __('lms_engagement.instructor_qa.no_lesson') }}</span>
                                @if ($question->accepted_answer_id)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700">{{ __('lms_engagement.instructor_qa.accepted') }}</span>
                                @endif
                                <span>{{ __('lms_engagement.instructor_qa.asked') }}: {{ $question->created_at?->format('Y-m-d H:i') }}</span>
                            </div>
                            @if ($question->title)
                                <h2 class="mt-2 text-lg font-semibold text-slate-900">{{ $question->title }}</h2>
                            @endif
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $question->body }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ __('lms_engagement.instructor_qa.student') }}: {{ $question->user?->name ?? '—' }}</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ __('lms_engagement.instructor_qa.answers') }}: {{ $question->answers_count }}</span>
                    </div>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        @forelse ($question->answers as $answer)
                            <div class="rounded-xl border p-4 {{ (string) $question->accepted_answer_id === (string) $answer->getKey() ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/40' }}">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="font-medium text-slate-700">{{ $answer->user?->name ?? '—' }}</span>
                                    <span>{{ $answer->created_at?->format('Y-m-d H:i') }}</span>
                                    @if ((string) $question->accepted_answer_id === (string) $answer->getKey())
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-700">{{ __('lms_engagement.instructor_qa.accepted_answer') }}</span>
                                    @endif
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $answer->body }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('lms_engagement.qa.no_answers') }}</p>
                        @endforelse

                        <form method="POST" action="{{ lms_route('instructor.qa.answer', $question) }}" class="space-y-2 pt-2">
                            @csrf
                            <label for="instructor-answer-{{ $question->getKey() }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.instructor_qa.answer_body') }}</label>
                            <textarea id="instructor-answer-{{ $question->getKey() }}" name="body" rows="2" required minlength="2" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>
                            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white hover:bg-indigo-500">
                                {{ __('lms_engagement.instructor_qa.submit_answer') }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.instructor_qa.empty') }}
                </div>
            @endforelse

            @include('frontend.components.pagination', ['paginator' => $questions])
        </section>
    </div>
@endsection
