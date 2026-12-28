@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => __('lms_catalog.admin.courses.title')])

    <form method="GET" action="{{ route('admin.lms.courses.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_catalog.admin.courses.search_placeholder')" />
        </div>
        <div class="w-44">
            <x-ui.select name="status" :label="__('lms_catalog.admin.courses.filters.status')">
                <option value="">{{ __('lms_catalog.admin.courses.filters.all_statuses') }}</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>
                        {{ __('lms_catalog.status.course.'.$statusOption) }}
                    </option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-44">
            <x-ui.select name="category" :label="__('lms_catalog.admin.courses.filters.category')">
                <option value="">{{ __('lms_catalog.admin.courses.filters.all_categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>
                        {{ $category->displayName() }}
                    </option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-56">
            <x-ui.select name="instructor" :label="__('lms_catalog.admin.courses.filters.instructor')">
                <option value="">{{ __('lms_catalog.admin.courses.filters.all_instructors') }}</option>
                @foreach ($instructors as $instructorOption)
                    <option value="{{ $instructorOption->user_id }}" @selected($filters['instructor'] === (string) $instructorOption->user_id)>
                        {{ $instructorOption->displayName() }}
                    </option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_catalog.admin.courses.filters.apply') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.courses.table.course') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.courses.table.instructor') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.courses.table.category') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.courses.table.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.courses.table.price') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.courses.table.updated') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_catalog.admin.courses.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($courses as $course)
                        @php
                            $statusVariant = match ($course->status) {
                                'approved', 'published' => 'emerald',
                                'submitted', 'under_review', 'changes_requested' => 'amber',
                                'rejected', 'suspended' => 'rose',
                                default => 'slate',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.lms.courses.show', $course) }}" class="font-medium text-slate-900 hover:text-indigo-600 dark:text-white">
                                    {{ $course->displayName() }}
                                </a>
                                <p class="text-xs text-slate-500">{{ $course->chapters_count }} {{ __('lms_catalog.admin.courses.overview.chapters') }} · {{ $course->lessons_count }} {{ __('lms_catalog.admin.courses.overview.lessons') }}</p>
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $course->instructor?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $course->category?->displayName() ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$statusVariant" size="sm">
                                    {{ __('lms_catalog.status.course.'.$course->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ lms_money($course->effectivePrice()) }}</td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $course->updated_at?->format('Y-m-d') }}</td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => route('admin.lms.courses.show', $course),
                                    'deleteUrl' => ($abilities['delete'] ?? false) && in_array($course->status, ['draft', 'rejected', 'archived'], true)
                                        ? route('admin.lms.courses.destroy', $course)
                                        : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center text-sm text-slate-500">
                                {{ __('lms.common.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$courses" />
    </x-ui.card>
@endsection
