@extends('frontend.portal-layout', ['portalArea' => 'instructor', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.ai_assistant.title'))

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.ai_assistant.heading') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.ai_assistant.title') }}</p>
        </div>

        <div role="note" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('lms_engagement.ai_assistant.demo_notice') }}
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

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.ai_assistant.heading') }}</h2>

                @if ($courses->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">{{ __('lms_engagement.ai_assistant.no_courses') }}</p>
                @else
                    <form method="POST" action="{{ lms_route('instructor.ai-assistant.generate') }}" class="mt-4 space-y-4" x-data="{ loading: false }" @submit="loading = true">
                        @csrf
                        <div>
                            <label for="assistant-course" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.ai_assistant.course') }}</label>
                            <select id="assistant-course" name="course_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                <option value="">{{ __('lms_engagement.ai_assistant.select_course') }}</option>
                                @foreach ($courses as $course)
                                    <option value="{{ $course->getKey() }}" @selected((string) old('course_id', $resultCourseId) === (string) $course->getKey())>{{ $course->displayName() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="assistant-mode" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.ai_assistant.mode') }}</label>
                            <select id="assistant-mode" name="mode" required class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                @foreach ($modes as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}" @selected(old('mode', $resultMode ?: 'outline') === $modeKey)>{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="assistant-topic" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.ai_assistant.topic') }} <span class="normal-case text-slate-400">({{ __('lms_engagement.common.optional') }})</span></label>
                            <textarea id="assistant-topic" name="topic" rows="3" placeholder="{{ __('lms_engagement.ai_assistant.topic_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('topic', $resultTopic) }}</textarea>
                        </div>

                        <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-50" :disabled="loading">
                            {{ __('lms_engagement.ai_assistant.generate') }}
                        </button>
                    </form>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ copied: false, copy(text) { navigator.clipboard?.writeText(text).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.ai_assistant.result_title') }}</h2>
                    @if ($result)
                        <button type="button" @click="copy(@js($result))" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50" x-text="copied ? @js(__('lms_engagement.ai_assistant.copied')) : @js(__('lms_engagement.ai_assistant.copy'))">
                            {{ __('lms_engagement.ai_assistant.copy') }}
                        </button>
                    @endif
                </div>

                @if ($result)
                    <p class="mt-2 text-xs text-slate-500">{{ $modes[$resultMode] ?? $resultMode }}</p>
                    <pre class="mt-3 whitespace-pre-wrap rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">{{ $result }}</pre>
                @else
                    <p class="mt-3 text-sm text-slate-500">{{ __('lms_engagement.common.empty') }}</p>
                @endif
            </section>
        </div>
    </div>
@endsection
