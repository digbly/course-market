@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => __('lms_catalog.admin.instructors.title')])

    <form method="GET" action="{{ route('admin.lms.instructors.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_catalog.admin.instructors.search_placeholder')" />
        </div>
        <div class="w-56">
            <x-ui.select name="status" :label="__('lms_catalog.admin.instructors.filters.status')">
                <option value="">{{ __('lms_catalog.admin.instructors.filters.all_statuses') }}</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>
                        {{ __('lms_catalog.status.instructor.'.$statusOption) }}
                    </option>
                @endforeach
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_catalog.admin.instructors.filters.apply') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.instructors.table.instructor') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.instructors.table.email') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.instructors.table.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.instructors.table.submitted') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_catalog.admin.instructors.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($instructors as $instructor)
                        @php
                            $statusVariant = match ($instructor->status) {
                                'approved' => 'emerald',
                                'submitted', 'under_review' => 'amber',
                                'rejected', 'suspended' => 'rose',
                                default => 'slate',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.lms.instructors.show', $instructor) }}" class="font-medium text-slate-900 hover:text-indigo-600 dark:text-white">
                                    {{ $instructor->displayName() }}
                                </a>
                                <p class="text-xs text-slate-500">{{ $instructor->slug }}</p>
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $instructor->user?->email ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$statusVariant" size="sm">
                                    {{ __('lms_catalog.status.instructor.'.$instructor->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">
                                {{ $instructor->submitted_at?->format('Y-m-d H:i') ?? '—' }}
                            </td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => route('admin.lms.instructors.show', $instructor),
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-slate-500">
                                {{ __('lms.common.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$instructors" />
    </x-ui.card>
@endsection
