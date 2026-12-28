@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', $title)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <a href="{{ lms_route('instructor.live.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            {{ __('lms.common.back') }}
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="POST" action="{{ $session->exists ? lms_route('instructor.live.update', ['session' => $session->id]) : lms_route('instructor.live.store') }}" class="space-y-5">
            @csrf
            @if ($session->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="live-course" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.common.course') }}</label>
                    <select id="live-course" name="course_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900" @disabled($session->exists)>
                        <option value="">{{ __('lms_learning.instructor.quizzes.has_course_required') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id', $session->course_id) === (string) $course->id)>{{ $course->displayName() }}</option>
                        @endforeach
                    </select>
                    @if ($session->exists)
                        <input type="hidden" name="course_id" value="{{ $session->course_id }}">
                    @endif
                    @if ($courses->isEmpty())
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_learning.instructor.live.no_course') }}</p>
                    @endif
                </div>
                <div>
                    <label for="live-lesson" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.attach_lesson') }}</label>
                    <select id="live-lesson" name="lesson_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        <option value="">{{ __('lms_learning.instructor.live.no_lesson') }}</option>
                        @foreach ($lessonOptions as $lesson)
                            <option value="{{ $lesson->id }}" @selected((string) old('lesson_id', $session->lesson_id) === (string) $lesson->id)>
                                {{ $lesson->course?->displayName() }} — {{ $lesson->displayTitle() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="live-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.title_label') }}</label>
                <input id="live-title" name="title" type="text" required maxlength="255" value="{{ old('title', $session->title) }}" placeholder="{{ __('lms_learning.instructor.live.title_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
            </div>

            <div>
                <label for="live-description" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.fields.description') }}</label>
                <textarea id="live-description" name="description" rows="3" placeholder="{{ __('lms_learning.instructor.live.description_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">{{ old('description', $session->description) }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="live-provider" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.provider') }}</label>
                    <select id="live-provider" name="provider" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        @foreach (['external', 'zoom', 'jitsi', 'google_meet'] as $providerOption)
                            <option value="{{ $providerOption }}" @selected(old('provider', $session->provider ?? 'external') === $providerOption)>{{ __('lms_learning.instructor.live.provider_'.$providerOption) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="live-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.status') }}</label>
                    <select id="live-status" name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        @foreach (\Modules\Lms\Models\LiveSession::STATUSES as $statusOption)
                            <option value="{{ $statusOption }}" @selected(old('status', $session->status ?? 'scheduled') === $statusOption)>{{ __('lms_learning.instructor.live.status_'.$statusOption) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="live-join-url" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.join_url') }}</label>
                    <input id="live-join-url" name="join_url" type="url" value="{{ old('join_url', $session->join_url) }}" placeholder="https://" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="live-recording-url" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.recording_url') }}</label>
                    <input id="live-recording-url" name="recording_url" type="url" value="{{ old('recording_url', $session->recording_url) }}" placeholder="https://" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-4">
                <div>
                    <label for="live-starts" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.starts_at') }}</label>
                    <input id="live-starts" name="starts_at" type="datetime-local" required value="{{ old('starts_at', $session->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="live-ends" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.ends_at') }}</label>
                    <input id="live-ends" name="ends_at" type="datetime-local" required value="{{ old('ends_at', $session->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="live-opens" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.join_opens_minutes') }}</label>
                    <input id="live-opens" name="join_opens_minutes" type="number" min="0" max="10080" required value="{{ old('join_opens_minutes', $session->join_opens_minutes ?? 15) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
                <div>
                    <label for="live-threshold" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.attendance_threshold') }}</label>
                    <input id="live-threshold" name="attendance_threshold_percent" type="number" min="0" max="100" required value="{{ old('attendance_threshold_percent', $session->attendance_threshold_percent ?? 70) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ lms_route('instructor.live.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms.common.back') }}</a>
                <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms.common.save') }}</button>
            </div>
        </form>
    </div>

    @if ($withAttendance)
        <section class="mt-8">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('lms_learning.instructor.live.attendance') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('lms_learning.instructor.live.attendance_hint') }}</p>

            <div class="mt-4 space-y-4">
                @forelse ($enrolledStudents as $student)
                    @php $attendance = $attendances->get((string) $student->id); @endphp
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-medium text-slate-900">{{ $student->name }}</p>
                                <p class="text-xs text-slate-500">{{ $student->email }}</p>
                            </div>
                            <div class="text-sm text-slate-600">
                                @if ($attendance)
                                    {{ __('lms_learning.instructor.live.status_'.$attendance->status) }} · {{ (int) $attendance->duration_seconds }}s
                                    @if ($attendance->adjusted_by)
                                        <span class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">{{ __('lms_learning.instructor.live.adjusted') }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </div>
                        </div>

                        <form method="POST" action="{{ lms_route('instructor.live.attendance.update', ['session' => $session->id, 'student' => $student->id]) }}" class="mt-3 grid gap-3 sm:grid-cols-5">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.attendance_status') }}</label>
                                <select name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                                    @foreach (\Modules\Lms\Models\LiveAttendance::statuses() as $statusOption)
                                        <option value="{{ $statusOption }}" @selected(($attendance?->status ?? 'registered') === $statusOption)>{{ __('lms_learning.instructor.live.status_'.$statusOption) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.duration_seconds') }}</label>
                                <input type="number" name="duration_seconds" min="0" value="{{ $attendance?->duration_seconds ?? 0 }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.live.adjustment_note') }}</label>
                                <input type="text" name="note" required maxlength="500" value="{{ $attendance?->adjustment_note }}" placeholder="{{ __('lms_learning.instructor.live.note_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ __('lms_learning.instructor.live.save_attendance') }}</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">
                        {{ __('lms_learning.instructor.live.no_students') }}
                    </div>
                @endforelse
            </div>
        </section>
    @endif
@endsection
