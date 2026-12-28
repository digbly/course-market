@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[14rem] flex-1">
            <x-ui.input name="q" :label="__('lms_engagement.common.search')" :value="$filters['q']" :placeholder="__('lms_engagement.admin.search_placeholder')" />
        </div>
        <div class="min-w-[10rem]">
            <x-ui.select name="course" :label="__('lms_engagement.admin.course')">
                <option value="">{{ __('lms_engagement.admin.all_courses') }}</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->getKey() }}" @selected($filters['course'] === (string) $course->getKey())>{{ $course->displayName() }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="min-w-[10rem]">
            <x-ui.select name="discussion_status" :label="__('lms_engagement.admin.discussion')">
                <option value="">{{ __('lms_engagement.admin.all_statuses') }}</option>
                <option value="published" @selected($filters['discussion_status'] === 'published')>{{ __('lms_engagement.admin.discussion_status_published') }}</option>
                <option value="hidden" @selected($filters['discussion_status'] === 'hidden')>{{ __('lms_engagement.admin.discussion_status_hidden') }}</option>
                <option value="removed" @selected($filters['discussion_status'] === 'removed')>{{ __('lms_engagement.admin.discussion_status_removed') }}</option>
            </x-ui.select>
        </div>
        <div class="min-w-[10rem]">
            <x-ui.select name="report_status" :label="__('lms_engagement.admin.reports_section')">
                <option value="">{{ __('lms_engagement.admin.all_statuses') }}</option>
                <option value="open" @selected($filters['report_status'] === 'open')>{{ __('lms_engagement.admin.report_status_open') }}</option>
                <option value="resolved" @selected($filters['report_status'] === 'resolved')>{{ __('lms_engagement.admin.report_status_resolved') }}</option>
                <option value="dismissed" @selected($filters['report_status'] === 'dismissed')>{{ __('lms_engagement.admin.report_status_dismissed') }}</option>
            </x-ui.select>
        </div>
        <div class="min-w-[10rem]">
            <x-ui.select name="question_status" :label="__('lms_engagement.admin.questions_section')">
                <option value="">{{ __('lms_engagement.admin.all_statuses') }}</option>
                <option value="published" @selected($filters['question_status'] === 'published')>{{ __('lms_engagement.admin.discussion_status_published') }}</option>
                <option value="hidden" @selected($filters['question_status'] === 'hidden')>{{ __('lms_engagement.admin.discussion_status_hidden') }}</option>
                <option value="removed" @selected($filters['question_status'] === 'removed')>{{ __('lms_engagement.admin.discussion_status_removed') }}</option>
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_engagement.admin.filter') }}</x-ui.button>
    </form>

    <div class="space-y-6">
        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-6 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_engagement.admin.discussions_section') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.course') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.student') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.discussion') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.status') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($discussions as $discussion)
                            <tr>
                                <td class="px-6 py-4 align-top font-medium text-slate-900 dark:text-white">{{ $discussion->course?->displayName() ?? '—' }}</td>
                                <td class="px-6 py-4 align-top">{{ $discussion->user?->name ?? $discussion->user_id }}</td>
                                <td class="max-w-md px-6 py-4 align-top">
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $discussion->title }}</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($discussion->body, 160) }}</p>
                                    <div class="mt-1 flex flex-wrap gap-2 text-xs text-slate-500 dark:text-slate-400">
                                        <span>{{ __('lms_engagement.admin.replies_count', ['count' => $discussion->replies_count]) }}</span>
                                        @if ($discussion->is_pinned)
                                            <x-ui.badge variant="amber" size="sm">{{ __('lms_engagement.admin.pinned') }}</x-ui.badge>
                                        @endif
                                        @if ($discussion->is_locked)
                                            <x-ui.badge variant="slate" size="sm">{{ __('lms_engagement.admin.locked') }}</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <x-ui.badge :variant="match ($discussion->status) { 'published' => 'emerald', 'hidden' => 'amber', 'removed' => 'rose', default => 'slate' }" size="sm">
                                        {{ __('lms_engagement.admin.discussion_status_'.$discussion->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    @if ($abilities['update'])
                                        <div class="flex max-w-xs flex-wrap gap-1.5">
                                            @if ($discussion->status !== 'published')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'discussion', 'id' => $discussion->getKey(), 'action' => 'publish', 'label' => __('lms_engagement.admin.publish')])
                                            @endif
                                            @if ($discussion->status !== 'hidden')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'discussion', 'id' => $discussion->getKey(), 'action' => 'hide', 'label' => __('lms_engagement.admin.hide')])
                                            @endif
                                            @if ($discussion->status !== 'removed')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'discussion', 'id' => $discussion->getKey(), 'action' => 'remove', 'label' => __('lms_engagement.admin.remove'), 'variant' => 'danger'])
                                            @endif
                                            @include('lms::admin.discussions.partials.action-form', ['type' => 'discussion', 'id' => $discussion->getKey(), 'action' => $discussion->is_pinned ? 'unpin' : 'pin', 'label' => $discussion->is_pinned ? __('lms_engagement.admin.unpin') : __('lms_engagement.admin.pin')])
                                            @include('lms::admin.discussions.partials.action-form', ['type' => 'discussion', 'id' => $discussion->getKey(), 'action' => $discussion->is_locked ? 'unlock' : 'lock', 'label' => $discussion->is_locked ? __('lms_engagement.admin.unlock') : __('lms_engagement.admin.lock')])
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_discussions') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$discussions" />
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-6 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_engagement.admin.replies_section') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.discussion') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.student') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.reply') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.status') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($replies as $reply)
                            <tr>
                                <td class="px-6 py-4 align-top">{{ $reply->discussion?->title ?? '—' }}</td>
                                <td class="px-6 py-4 align-top">{{ $reply->user?->name ?? $reply->user_id }}</td>
                                <td class="max-w-md px-6 py-4 align-top text-slate-600 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($reply->body, 160) }}</td>
                                <td class="px-6 py-4 align-top">
                                    <x-ui.badge :variant="match ($reply->status) { 'published' => 'emerald', 'hidden' => 'amber', 'removed' => 'rose', default => 'slate' }" size="sm">
                                        {{ __('lms_engagement.admin.discussion_status_'.$reply->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    @if ($abilities['update'])
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($reply->status !== 'published')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'reply', 'id' => $reply->getKey(), 'action' => 'publish', 'label' => __('lms_engagement.admin.publish')])
                                            @endif
                                            @if ($reply->status !== 'hidden')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'reply', 'id' => $reply->getKey(), 'action' => 'hide', 'label' => __('lms_engagement.admin.hide')])
                                            @endif
                                            @if ($reply->status !== 'removed')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'reply', 'id' => $reply->getKey(), 'action' => 'remove', 'label' => __('lms_engagement.admin.remove'), 'variant' => 'danger'])
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_replies') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$replies" />
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-6 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_engagement.admin.reports_section') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.reporter') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.target') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.reason') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.status') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($reports as $report)
                            <tr>
                                <td class="px-6 py-4 align-top">
                                    <p class="text-slate-900 dark:text-white">{{ $report->reporter?->name ?? $report->reporter_id }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $report->created_at?->format('Y-m-d H:i') }}</p>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-200">{{ class_basename($report->reportable_type) }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">#{{ $report->reportable_id }}</p>
                                </td>
                                <td class="max-w-sm px-6 py-4 align-top">
                                    <p class="text-slate-700 dark:text-slate-200">{{ $report->reason }}</p>
                                    @if ($report->note)
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_engagement.admin.note') }}: {{ $report->note }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <x-ui.badge :variant="match ($report->status) { 'open' => 'amber', 'resolved' => 'emerald', 'dismissed' => 'slate', default => 'slate' }" size="sm">
                                        {{ __('lms_engagement.admin.report_status_'.$report->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    @if ($abilities['update'])
                                        <form method="POST" action="{{ route('admin.lms.discussions.update') }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="target_type" value="report">
                                            <input type="hidden" name="target_id" value="{{ $report->getKey() }}">
                                            <input type="text" name="note" maxlength="2000" value="{{ $report->note }}" placeholder="{{ __('lms_engagement.admin.note') }}" class="w-40 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-white/10 dark:bg-slate-900 dark:text-slate-100">
                                            @if ($report->status === 'open')
                                                <x-ui.button type="submit" name="action" value="resolve" variant="secondary" size="xs">{{ __('lms_engagement.admin.resolve') }}</x-ui.button>
                                                <x-ui.button type="submit" name="action" value="dismiss" variant="outline" size="xs">{{ __('lms_engagement.admin.dismiss') }}</x-ui.button>
                                            @else
                                                <x-ui.button type="submit" name="action" value="reopen" variant="outline" size="xs">{{ __('lms_engagement.admin.reopen') }}</x-ui.button>
                                            @endif
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_reports') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$reports" />
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-6 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_engagement.admin.questions_section') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.course') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.student') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.question') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.status') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($questions as $question)
                            <tr>
                                <td class="px-6 py-4 align-top">
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $question->course?->displayName() ?? '—' }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $question->lesson?->displayTitle() ?? __('lms_engagement.admin.no_lesson') }}</p>
                                </td>
                                <td class="px-6 py-4 align-top">{{ $question->user?->name ?? $question->user_id }}</td>
                                <td class="max-w-md px-6 py-4 align-top">
                                    @if ($question->title)
                                        <p class="font-medium text-slate-900 dark:text-white">{{ $question->title }}</p>
                                    @endif
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($question->body, 160) }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ __('lms_engagement.admin.answer_count', ['count' => $question->answers_count]) }}</p>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <x-ui.badge :variant="match ($question->status) { 'published' => 'emerald', 'hidden' => 'amber', 'removed' => 'rose', default => 'slate' }" size="sm">
                                        {{ __('lms_engagement.admin.discussion_status_'.$question->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    @if ($abilities['update'])
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($question->status !== 'published')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'question', 'id' => $question->getKey(), 'action' => 'publish', 'label' => __('lms_engagement.admin.publish')])
                                            @endif
                                            @if ($question->status !== 'hidden')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'question', 'id' => $question->getKey(), 'action' => 'hide', 'label' => __('lms_engagement.admin.hide')])
                                            @endif
                                            @if ($question->status !== 'removed')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'question', 'id' => $question->getKey(), 'action' => 'remove', 'label' => __('lms_engagement.admin.remove'), 'variant' => 'danger'])
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_questions') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$questions" />
        </x-ui.card>

        <x-ui.card class="overflow-hidden">
            <div class="border-b border-slate-200/80 px-6 py-4 dark:border-white/10">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_engagement.admin.answers_section') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.question') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.student') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.answer') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.status') }}</th>
                            <th class="px-6 py-3">{{ __('lms_engagement.admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($answers as $answer)
                            <tr>
                                <td class="px-6 py-4 align-top">
                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-200">{{ $answer->question?->title ?? \Illuminate\Support\Str::limit($answer->question?->body, 80) }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $answer->question?->course?->displayName() ?? '—' }}</p>
                                </td>
                                <td class="px-6 py-4 align-top">{{ $answer->user?->name ?? $answer->user_id }}</td>
                                <td class="max-w-md px-6 py-4 align-top text-slate-600 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($answer->body, 160) }}</td>
                                <td class="px-6 py-4 align-top">
                                    <x-ui.badge :variant="match ($answer->status) { 'published' => 'emerald', 'hidden' => 'amber', 'removed' => 'rose', default => 'slate' }" size="sm">
                                        {{ __('lms_engagement.admin.discussion_status_'.$answer->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    @if ($abilities['update'])
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($answer->status !== 'published')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'answer', 'id' => $answer->getKey(), 'action' => 'publish', 'label' => __('lms_engagement.admin.publish')])
                                            @endif
                                            @if ($answer->status !== 'hidden')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'answer', 'id' => $answer->getKey(), 'action' => 'hide', 'label' => __('lms_engagement.admin.hide')])
                                            @endif
                                            @if ($answer->status !== 'removed')
                                                @include('lms::admin.discussions.partials.action-form', ['type' => 'answer', 'id' => $answer->getKey(), 'action' => 'remove', 'label' => __('lms_engagement.admin.remove'), 'variant' => 'danger'])
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_answers') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-ui.pagination :paginator="$answers" />
        </x-ui.card>
    </div>
@endsection
