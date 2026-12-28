@extends('admin::layouts.app')

@section('content')
    @php
        $statusVariant = match ($course->status) {
            'approved', 'published' => 'emerald',
            'submitted', 'under_review', 'changes_requested' => 'amber',
            'rejected', 'suspended' => 'rose',
            default => 'slate',
        };
        $formatSize = fn (int $bytes): string => $bytes >= 1048576
            ? number_format($bytes / 1048576, 2).' MB'
            : ($bytes >= 1024 ? number_format($bytes / 1024, 1).' KB' : $bytes.' B');
        $deletable = in_array($course->status, ['draft', 'rejected', 'archived'], true);
        $thumbnailUrl = $course->thumbnailUrl();
        $coverUrl = $course->coverUrl();
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2">
                <x-ui.badge :variant="$statusVariant" dot>{{ __('lms_catalog.status.course.'.$course->status) }}</x-ui.badge>
                <span class="truncate text-xs text-slate-500">{{ $course->displaySlug() }}</span>
            </div>
            <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $course->displayName() }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button variant="outline" :href="route('admin.lms.courses.index')">{{ __('lms_catalog.admin.courses.overview.back') }}</x-ui.button>

            @if (($abilities['update'] ?? false) && in_array('feature', $allowedActions, true))
                <form method="POST" action="{{ route('admin.lms.courses.update', $course) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="feature" />
                    <x-ui.button type="submit" variant="secondary" icon="sparkles">
                        {{ __('lms_catalog.admin.courses.moderation.actions.feature') }}
                        ({{ $course->is_featured ? __('lms.common.yes') : __('lms.common.no') }})
                    </x-ui.button>
                </form>
            @endif

            @if (($abilities['delete'] ?? false) && $deletable)
                <form method="POST" action="{{ route('admin.lms.courses.destroy', $course) }}" onsubmit="return confirm(@js(__('lms.common.confirm')))">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" icon="trash-2">{{ __('lms.common.delete') }}</x-ui.button>
                </form>
            @endif
        </div>
    </div>

    @if (! empty($course->review_notes))
        <div class="mb-6">
            <x-ui.alert variant="warning" :title="__('lms_catalog.admin.courses.overview.review_notes')">
                <p style="white-space: pre-line">{{ $course->review_notes }}</p>
            </x-ui.alert>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.overview.title') }}</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.instructor') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->instructor?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.category') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->category?->displayName() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.level') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ __('lms_catalog.status.level.'.$course->level) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.language') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->language }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.price') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ lms_money($course->basePrice()) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.sale_price') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->sale_price !== null ? lms_money($course->sale_price) : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.duration') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ lms_duration((int) $course->duration_minutes) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.students') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->enrollment_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.rating') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ number_format((float) $course->rating_avg, 2) }} ({{ $course->rating_count }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.tags') }}</dt>
                        <dd class="mt-1 flex flex-wrap gap-1.5">
                            @forelse ($course->tags as $tag)
                                <x-ui.badge size="sm">{{ $tag->name }}</x-ui.badge>
                            @empty
                                <span class="text-sm text-slate-500">—</span>
                            @endforelse
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.submitted_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->submitted_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.approved_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->approved_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.published_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->published_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.created_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div style="grid-column: span 2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.short_description') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $course->displayShortDescription() ?: '—' }}</dd>
                    </div>
                    <div style="grid-column: span 2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.description') }}</dt>
                        <dd class="mt-1 text-sm" style="white-space: pre-line" text-slate-700 dark:text-slate-200">{{ $course->displayDescription() ?: '—' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.curriculum.title') }}</h2>

                @if ($course->chapters->isEmpty() && $looseLessons->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.curriculum.empty') }}</p>
                @else
                    <div class="space-y-5">
                        @foreach ($course->chapters as $chapter)
                            <div>
                                <div class="mb-2 flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $chapter->displayTitle() }}</h3>
                                    <x-ui.badge :variant="$chapter->is_published ? 'emerald' : 'slate'" size="sm">
                                        {{ $chapter->is_published ? __('lms_catalog.admin.courses.curriculum.published') : __('lms_catalog.status.course.draft') }}
                                    </x-ui.badge>
                                    <span class="text-xs text-slate-500">{{ $chapter->lessons->count() }} {{ __('lms_catalog.admin.courses.curriculum.lessons') }}</span>
                                </div>

                                @if ($chapter->lessons->isEmpty())
                                    <p class="text-xs text-slate-500">{{ __('lms.common.empty') }}</p>
                                @else
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left text-sm">
                                            <thead class="border-b border-slate-200/80 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10">
                                                <tr>
                                                    <th class="py-2 pr-3">{{ __('lms.fields.name') }}</th>
                                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.curriculum.type') }}</th>
                                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.curriculum.duration') }}</th>
                                                    <th class="py-2">{{ __('lms_catalog.admin.courses.curriculum.lesson_flags') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                                                @foreach ($chapter->lessons as $lesson)
                                                    <tr>
                                                        <td class="py-2 pr-3 font-medium text-slate-900 dark:text-white">{{ $lesson->displayTitle() }}</td>
                                                        <td class="py-2 pr-3">
                                                            <x-ui.badge size="sm">{{ __('lms_catalog.status.lesson_type.'.$lesson->type) }}</x-ui.badge>
                                                        </td>
                                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">
                                                            {{ $lesson->duration_seconds > 0 ? gmdate('H:i:s', (int) $lesson->duration_seconds) : '—' }}
                                                        </td>
                                                        <td class="py-2">
                                                            <div class="flex flex-wrap gap-1">
                                                                @if ($lesson->is_published)
                                                                    <x-ui.badge variant="emerald" size="sm">{{ __('lms_catalog.admin.courses.curriculum.published') }}</x-ui.badge>
                                                                @endif
                                                                @if ($lesson->is_free_preview)
                                                                    <x-ui.badge variant="indigo" size="sm">{{ __('lms_catalog.admin.courses.curriculum.free_preview') }}</x-ui.badge>
                                                                @endif
                                                                @if ($lesson->is_required)
                                                                    <x-ui.badge size="sm">{{ __('lms_catalog.admin.courses.curriculum.required') }}</x-ui.badge>
                                                                @endif
                                                                @if ($lesson->downloadable)
                                                                    <x-ui.badge variant="cyan" size="sm">{{ __('lms_catalog.admin.courses.curriculum.downloadable') }}</x-ui.badge>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        @if ($looseLessons->isNotEmpty())
                            <div>
                                <h3 class="mb-2 text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.curriculum.no_chapter') }}</h3>
                                <ul class="divide-y divide-slate-100 text-sm dark:divide-white/[0.06]">
                                    @foreach ($looseLessons as $lesson)
                                        <li class="flex items-center justify-between py-2">
                                            <span class="font-medium text-slate-900 dark:text-white">{{ $lesson->displayTitle() }}</span>
                                            <x-ui.badge size="sm">{{ __('lms_catalog.status.lesson_type.'.$lesson->type) }}</x-ui.badge>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.media.title') }}</h2>

                <div class="mb-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.media.thumbnail') }}</p>
                        @if ($thumbnailUrl)
                            <img src="{{ $thumbnailUrl }}" alt="{{ __('lms_catalog.admin.courses.media.thumbnail') }}" class="h-24 w-44 rounded-xl border border-slate-200 object-cover dark:border-white/10" />
                        @else
                            <span class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.overview.not_provided') }}</span>
                        @endif
                    </div>
                    <div>
                        <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.media.cover') }}</p>
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ __('lms_catalog.admin.courses.media.cover') }}" class="h-24 w-44 rounded-xl border border-slate-200 object-cover dark:border-white/10" />
                        @else
                            <span class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.overview.not_provided') }}</span>
                        @endif
                    </div>
                </div>

                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.media.used_assets') }}</p>
                @if ($mediaAssets->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.media.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200/80 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10">
                                <tr>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.media.table.title') }}</th>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.media.type') }}</th>
                                    <th class="py-2">{{ __('lms_catalog.admin.courses.media.size') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                                @foreach ($mediaAssets as $asset)
                                    <tr>
                                        <td class="py-2 pr-3 font-medium text-slate-900 dark:text-white">{{ $asset->title }}</td>
                                        <td class="py-2 pr-3"><x-ui.badge size="sm">{{ __('lms_catalog.status.media_type.'.$asset->type) }}</x-ui.badge></td>
                                        <td class="py-2 text-slate-600 dark:text-slate-300">{{ $formatSize((int) $asset->size) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.history.status_title') }}</h2>

                @if ($course->statusHistories->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.history.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200/80 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10">
                                <tr>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.history.when') }}</th>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.history.from') }}</th>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.history.to') }}</th>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.courses.history.actor') }}</th>
                                    <th class="py-2">{{ __('lms_catalog.admin.courses.history.note') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                                @foreach ($course->statusHistories as $history)
                                    <tr>
                                        <td class="whitespace-nowrap py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $history->created_at?->format('Y-m-d H:i') }}</td>
                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $history->from_status ? __('lms_catalog.status.course.'.$history->from_status) : '—' }}</td>
                                        <td class="py-2 pr-3">
                                            <x-ui.badge size="sm">{{ __('lms_catalog.status.course.'.$history->to_status) }}</x-ui.badge>
                                        </td>
                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $history->actor?->name ?? '—' }}</td>
                                        <td class="py-2 text-slate-600 dark:text-slate-300">{{ $history->note ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <h2 class="mb-4 mt-6 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.history.revisions_title') }}</h2>
                @if ($course->revisions->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.history.revisions_empty') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach ($course->revisions as $revision)
                            <details class="rounded-xl border border-slate-200 p-3 text-sm dark:border-white/10">
                                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                                    <span class="font-medium text-slate-900 dark:text-white">{{ $revision->summary ?: '—' }}</span>
                                    <span class="text-xs text-slate-500">
                                        {{ $revision->actor?->name ?? '—' }} · {{ $revision->created_at?->format('Y-m-d H:i') }}
                                    </span>
                                </summary>
                                <pre class="mt-3 max-h-72 overflow-y-auto rounded-lg bg-slate-50 p-3 text-xs text-slate-700 dark:bg-slate-950 dark:text-slate-300">{{ json_encode($revision->snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-5">
            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.courses.moderation.title') }}</h2>

                @if (($abilities['update'] ?? false) && $allowedActions !== [])
                    <form method="POST" action="{{ route('admin.lms.courses.update', $course) }}" class="space-y-4"
                          onsubmit="return confirm(@js(__('lms_catalog.admin.courses.moderation.confirm')))">
                        @csrf
                        @method('PUT')

                        <x-ui.select name="action" :label="__('lms_catalog.admin.courses.moderation.action')" required>
                            @foreach ($allowedActions as $allowedAction)
                                <option value="{{ $allowedAction }}" @selected(old('action') === $allowedAction)>
                                    {{ __('lms_catalog.admin.courses.moderation.actions.'.$allowedAction) }}
                                </option>
                            @endforeach
                        </x-ui.select>

                        @include('lms::partials.textarea', [
                            'name' => 'reason',
                            'label' => __('lms_catalog.admin.courses.moderation.reason'),
                            'value' => old('reason', ''),
                            'rows' => 3,
                        ])

                        @include('lms::partials.textarea', [
                            'name' => 'note',
                            'label' => __('lms_catalog.admin.courses.moderation.note'),
                            'value' => old('note', ''),
                            'rows' => 3,
                        ])

                        <div class="flex justify-end">
                            <x-ui.button type="submit">{{ __('lms_catalog.admin.courses.moderation.submit') }}</x-ui.button>
                        </div>
                    </form>
                @elseif ($allowedActions === [])
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.courses.moderation.no_actions') }}</p>
                @else
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.instructors.detail.payment_restricted') }}</p>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection
