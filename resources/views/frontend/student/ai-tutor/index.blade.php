@php
    $chatMessages = [];
    if ($question) {
        $chatMessages[] = ['role' => 'user', 'text' => $question];
    }
    if ($answer) {
        $chatMessages[] = ['role' => 'assistant', 'text' => $answer];
    }
@endphp

@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.ai_tutor.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.ai_tutor.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.ai_tutor.title') }}</p>
            </div>
            <a href="{{ lms_route('student.profile.edit') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_engagement.profile.title') }}
            </a>
        </div>

        <div role="note" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ __('lms_engagement.ai_tutor.demo_notice') }}
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section
                class="flex min-h-[28rem] flex-col rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2"
                x-data="{
                    messages: @js($chatMessages),
                    message: '',
                    courseId: @js((string) ($selectedCourseId ?? '')),
                    loading: false,
                    error: '',
                    endpoint: @js(lms_route('student.ai-tutor.message')),
                    csrf: @js(csrf_token()),
                    labels: {
                        you: @js(__('lms_engagement.ai_tutor.you')),
                        assistant: @js(__('lms_engagement.ai_tutor.assistant')),
                        error: @js(__('lms_engagement.common.empty')),
                    },
                    async send() {
                        const text = this.message.trim();
                        if (!text || this.loading) return;
                        this.error = '';
                        this.messages.push({ role: 'user', text });
                        this.message = '';
                        this.loading = true;
                        try {
                            const response = await fetch(this.endpoint, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': this.csrf,
                                },
                                body: JSON.stringify({ message: text, course_id: this.courseId || null }),
                            });
                            const data = await response.json();
                            if (!response.ok) {
                                this.error = data?.message || this.labels.error;
                                return;
                            }
                            this.messages.push({ role: 'assistant', text: data.answer });
                        } catch (e) {
                            this.error = this.labels.error;
                        } finally {
                            this.loading = false;
                        }
                    },
                    clearChat() {
                        this.messages = [];
                        this.error = '';
                    },
                }"
            >
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.ai_tutor.heading') }}</h2>
                    <button type="button" @click="clearChat()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                        {{ __('lms_engagement.ai_tutor.clear') }}
                    </button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5" aria-live="polite">
                    <p x-show="messages.length === 0" x-cloak class="text-sm text-slate-500">{{ __('lms_engagement.ai_tutor.empty') }}</p>

                    <template x-for="(item, index) in messages" :key="index">
                        <div class="flex" :class="item.role === 'user' ? 'justify-end' : 'justify-start'">
                            <div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm" :class="item.role === 'user' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-800'">
                                <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide opacity-70" x-text="item.role === 'user' ? labels.you : labels.assistant"></p>
                                <p class="whitespace-pre-line" x-text="item.text"></p>
                            </div>
                        </div>
                    </template>

                    <p x-show="loading" x-cloak class="text-xs text-slate-500">{{ __('lms_engagement.common.loading') }}</p>
                    <p x-show="error" x-cloak class="text-xs text-rose-600" x-text="error"></p>
                </div>

                <form method="POST" action="{{ lms_route('student.ai-tutor.message') }}" @submit.prevent="send()" class="space-y-3 border-t border-slate-100 px-5 py-4">
                    @csrf
                    <div>
                        <label for="ai-course" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.ai_tutor.course') }}</label>
                        <select id="ai-course" name="course_id" x-model="courseId" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="">{{ __('lms_engagement.ai_tutor.auto_course') }}</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->getKey() }}" @selected((string) ($selectedCourseId ?? '') === (string) $course->getKey())>{{ $course->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ai-message" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.ai_tutor.message_placeholder') }}</label>
                        <textarea id="ai-message" name="message" rows="3" required maxlength="2000" x-ref="aiMessage" x-model="message" placeholder="{{ __('lms_engagement.ai_tutor.message_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-50" :disabled="loading">
                            {{ __('lms_engagement.ai_tutor.send') }}
                        </button>
                    </div>
                </form>
            </section>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.ai_tutor.suggested') }}</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @forelse ($suggestedPrompts as $prompt)
                            <button
                                type="button"
                                @click="$refs.aiMessage.value = @js($prompt); $refs.aiMessage.dispatchEvent(new Event('input')); $refs.aiMessage.focus();"
                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-left text-xs font-medium text-slate-700 hover:bg-slate-100"
                            >
                                {{ $prompt }}
                            </button>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('lms_engagement.ai_tutor.empty') }}</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.ai_tutor.course') }}</h2>
                    @if ($courses->isEmpty())
                        <p class="mt-2 text-sm text-slate-500">{{ __('lms_engagement.ai_tutor.no_courses') }}</p>
                    @else
                        <ul class="mt-2 space-y-1 text-sm text-slate-600">
                            @foreach ($courses as $course)
                                <li>{{ $course->displayName() }}</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endsection
