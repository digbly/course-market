@extends('admin::layouts.app')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>

        @if (! empty($abilities['templates']))
            <x-ui.button :href="route('admin.lms.certificates.templates.index')" variant="secondary" icon="layout-template">
                {{ __('lms_learning.admin.certificates.templates_link') }}
            </x-ui.button>
        @endif
    </div>

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_learning.admin.certificates.search_placeholder')" />
        </div>

        <x-ui.select name="status" :label="__('lms.common.status')">
            <option value="">{{ __('lms.common.all') }}</option>
            <option value="valid" @selected($filters['status'] === 'valid')>{{ __('lms_learning.status.certificate.valid') }}</option>
            <option value="revoked" @selected($filters['status'] === 'revoked')>{{ __('lms_learning.status.certificate.revoked') }}</option>
        </x-ui.select>

        <x-ui.select name="course_id" :label="__('lms.common.course')">
            <option value="">{{ __('lms.common.all') }}</option>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected($filters['course_id'] === $course->id)>{{ $course->displayName() ?: $course->id }}</option>
            @endforeach
        </x-ui.select>

        <div class="sm:col-span-4 flex justify-end">
            <x-ui.button type="submit" variant="secondary" icon="filter">{{ __('lms.common.search') }}</x-ui.button>
        </div>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_learning.fields.certificate_number') }}</th>
                        <th class="px-6 py-3">{{ __('lms.common.student') }}</th>
                        <th class="px-6 py-3">{{ __('lms.common.course') }}</th>
                        <th class="px-6 py-3">{{ __('lms_learning.fields.issued_at') }}</th>
                        <th class="px-6 py-3">{{ __('lms.common.status') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($certificates as $certificate)
                        <tr>
                            <td class="px-6 py-4 font-mono text-xs font-medium text-slate-900 dark:text-white">{{ $certificate->certificate_number }}</td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900 dark:text-white">{{ $certificate->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $certificate->user?->email }}</p>
                            </td>
                            <td class="px-6 py-4">{{ $certificate->course?->displayName() ?: '—' }}</td>
                            <td class="px-6 py-4">{{ $certificate->issued_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-6 py-4">
                                @if ($certificate->isRevoked())
                                    <x-ui.badge variant="rose" size="sm">{{ __('lms_learning.status.certificate.revoked') }}</x-ui.badge>
                                    @if ($certificate->revoked_reason)
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $certificate->revoked_reason }}</p>
                                    @endif
                                @else
                                    <x-ui.badge variant="emerald" size="sm">{{ __('lms_learning.status.certificate.valid') }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if ($abilities['delete'] && ! $certificate->isRevoked())
                                    <details class="inline-block text-left">
                                        <summary class="cursor-pointer rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                                            {{ __('lms_learning.actions.revoke') }}
                                        </summary>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.lms.certificates.destroy', $certificate) }}"
                                            class="mt-2 w-64 space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm dark:border-white/10 dark:bg-slate-900"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.input name="reason" :label="__('lms_learning.fields.reason')" placeholder="{{ __('lms_learning.admin.certificates.reason_placeholder') }}" required />
                                            <x-ui.button type="submit" variant="danger" size="sm">{{ __('lms_learning.actions.revoke') }}</x-ui.button>
                                        </form>
                                    </details>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms.common.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$certificates" />
    </x-ui.card>
@endsection
