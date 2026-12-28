@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.qa.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ __('lms_engagement.qa.title') }}</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $course->displayName() }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.qa.heading') }}</p>
            </div>
            <a href="{{ lms_route('student.discussions.index', $course) }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_engagement.discussions.title') }}
            </a>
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

        <form method="GET" action="{{ lms_route('student.qa.index', $course) }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="min-w-[14rem] flex-1">
                <label for="qa-search" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.qa.search_placeholder') }}</label>
                <input id="qa-search" name="q" type="search" value="{{ $search }}" placeholder="{{ __('lms_engagement.qa.search_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
            <div class="min-w-[12rem]">
                <label for="qa-lesson-filter" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.qa.lesson') }}</label>
                <select id="qa-lesson-filter" name="lesson" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">{{ __('lms_engagement.qa.all_lessons') }}</option>
                    @foreach ($lessons as $lesson)
                        <option value="{{ $lesson->getKey() }}" @selected($lessonFilter === (string) $lesson->getKey())>{{ $lesson->displayTitle() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                {{ __('lms_engagement.common.filter') }}
            </button>
            @if ($search !== '' || $lessonFilter)
                <a href="{{ lms_route('student.qa.index', $course) }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('lms_engagement.common.reset') }}
                </a>
            @endif
        </form>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.qa.ask_question') }}</h2>

            @if ($lessons->isEmpty())
                <p class="mt-3 text-sm text-slate-500">{{ __('lms_engagement.qa.no_questions') }}</p>
            @else
                <form method="POST" action="{{ lms_route('student.qa.store', $course) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="qa-lesson" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.qa.lesson') }}</label>
                            <select id="qa-lesson" name="lesson_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                @foreach ($lessons as $lesson)
                                    <option value="{{ $lesson->getKey() }}" @selected((string) old('lesson_id', $lessonFilter) === (string) $lesson->getKey())>{{ $lesson->displayTitle() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="qa-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.qa.question_title') }} <span class="normal-case text-slate-400">({{ __('lms_engagement.common.optional') }})</span></label>
                            <input id="qa-title" name="title" type="text" value="{{ old('title') }}" maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        </div>
                    </div>
                    <div>
                        <label for="qa-body" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.qa.question_body') }}</label>
                        <textarea id="qa-body" name="body" rows="3" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('body') }}</textarea>
                    </div>
                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">
                        {{ __('lms_engagement.qa.submit_question') }}
                    </button>
                </form>
            @endif
        </section>

        <section class="space-y-4">
            @forelse ($questions as $question)
                <article id="question-{{ $question->getKey() }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($question->accepted_answer_id)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">{{ __('lms_engagement.qa.accepted_answer') }}</span>
                                @endif
                                @if ($question->lesson)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $question->lesson->displayTitle() }}</span>
                                @endif
                            </div>
                            @if ($question->title)
                                <h2 class="mt-2 text-lg font-semibold text-slate-900">{{ $question->title }}</h2>
                            @endif
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $question->body }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ __('lms_engagement.qa.asked_by') }}: {{ $question->user?->name ?? '—' }} · {{ $question->created_at?->format('Y-m-d H:i') }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ lms_route('student.community.reaction.toggle') }}">
                            @csrf
                            <input type="hidden" name="reactable_type" value="question">
                            <input type="hidden" name="reactable_id" value="{{ $question->getKey() }}">
                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                {{ __('lms_engagement.common.like') }} ({{ $question->reactions_count }})
                            </button>
                        </form>

                        @php $followingQuestion = in_array((string) $question->getKey(), $followedQuestionIds, true); @endphp
                        <form method="POST" action="{{ lms_route('student.community.follow.toggle') }}">
                            @csrf
                            <input type="hidden" name="followable_type" value="question">
                            <input type="hidden" name="followable_id" value="{{ $question->getKey() }}">
                            <button type="submit" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                {{ $followingQuestion ? __('lms_engagement.common.unfollow') : __('lms_engagement.common.follow') }}
                            </button>
                        </form>

                        <details class="relative">
                            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.qa.report') }}</summary>
                            <form method="POST" action="{{ lms_route('student.community.report') }}" class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                @csrf
                                <input type="hidden" name="reportable_type" value="question">
                                <input type="hidden" name="reportable_id" value="{{ $question->getKey() }}">
                                <label class="block text-xs font-semibold text-slate-600" for="q-report-{{ $question->getKey() }}">{{ __('lms_engagement.qa.report_reason') }}</label>
                                <textarea id="q-report-{{ $question->getKey() }}" name="reason" rows="2" required minlength="3" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800"></textarea>
                                <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-700">{{ __('lms_engagement.qa.submit_report') }}</button>
                            </form>
                        </details>
                    </div>

                    <div class="space-y-3 border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.qa.answers') }} ({{ $question->answers_count }})</h3>

                        @forelse ($question->answers as $answer)
                            <div class="rounded-xl border p-4 {{ (string) $question->accepted_answer_id === (string) $answer->getKey() ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/40' }}">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="font-medium text-slate-700">{{ $answer->user?->name ?? '—' }}</span>
                                    <span>{{ $answer->created_at?->format('Y-m-d H:i') }}</span>
                                    @if ((string) $question->accepted_answer_id === (string) $answer->getKey())
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-700">{{ __('lms_engagement.qa.accepted') }}</span>
                                    @endif
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $answer->body }}</p>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ lms_route('student.community.reaction.toggle') }}">
                                        @csrf
                                        <input type="hidden" name="reactable_type" value="answer">
                                        <input type="hidden" name="reactable_id" value="{{ $answer->getKey() }}">
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                            {{ __('lms_engagement.common.like') }} ({{ $answer->reactions_count }})
                                        </button>
                                    </form>

                                    @if ((string) $question->user_id === (string) auth()->id() || (string) $question->accepted_answer_id !== (string) $answer->getKey())
                                        <form method="POST" action="{{ lms_route('student.qa.accept', [$question, $answer]) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-100">
                                                {{ __('lms_engagement.qa.accept') }}
                                            </button>
                                        </form>
                                    @endif

                                    <details class="relative">
                                        <summary class="cursor-pointer list-none rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.qa.report') }}</summary>
                                        <form method="POST" action="{{ lms_route('student.community.report') }}" class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-white p-3">
                                            @csrf
                                            <input type="hidden" name="reportable_type" value="answer">
                                            <input type="hidden" name="reportable_id" value="{{ $answer->getKey() }}">
                                            <label class="block text-xs font-semibold text-slate-600" for="a-report-{{ $answer->getKey() }}">{{ __('lms_engagement.qa.report_reason') }}</label>
                                            <textarea id="a-report-{{ $answer->getKey() }}" name="reason" rows="2" required minlength="3" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800"></textarea>
                                            <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-slate-700">{{ __('lms_engagement.qa.submit_report') }}</button>
                                        </form>
                                    </details>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('lms_engagement.qa.no_answers') }}</p>
                        @endforelse

                        <form method="POST" action="{{ lms_route('student.qa.answer', $question) }}" class="space-y-2 pt-2">
                            @csrf
                            <label for="answer-body-{{ $question->getKey() }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.qa.answer_body') }}</label>
                            <textarea id="answer-body-{{ $question->getKey() }}" name="body" rows="2" required minlength="2" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>
                            <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-medium text-white hover:bg-indigo-500">
                                {{ __('lms_engagement.qa.submit_answer') }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    {{ __('lms_engagement.qa.no_questions') }}
                </div>
            @endforelse

            @include('frontend.components.pagination', ['paginator' => $questions])
        </section>
    </div>
@endsection
