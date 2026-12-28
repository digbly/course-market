@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <x-ui.card class="mb-6 p-5">
        <form method="GET" action="{{ route('admin.lms.audit-logs.index') }}" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.select name="action" :label="__('lms_admin.audit.action')">
                    <option value="">{{ __('lms_admin.audit.all_actions') }}</option>
                    @foreach ($actions as $actionOption)
                        <option value="{{ $actionOption }}" @selected($filters['action'] === $actionOption)>{{ $actionOption }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input name="user" :label="__('lms_admin.audit.user')" :value="$filters['user']" :placeholder="__('lms_admin.audit.user_placeholder')" />
                <x-ui.input type="date" name="from" :label="__('lms_admin.audit.from')" :value="$filters['from']" />
                <x-ui.input type="date" name="to" :label="__('lms_admin.audit.to')" :value="$filters['to']" />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button type="submit" icon="filter">{{ __('lms_admin.audit.apply') }}</x-ui.button>
                <x-ui.button :href="route('admin.lms.audit-logs.index')" variant="outline">{{ __('lms_admin.audit.reset') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.date') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.action') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.user') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.subject') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.description') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.properties') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.audit.ip') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-500 dark:text-slate-400">
                                {{ optional($log->created_at)->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-ui.badge variant="indigo" size="sm">{{ $log->action }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-300">
                                {{ $log->user?->name ?? ($log->user_id ?: __('lms_admin.audit.system')) }}
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                                @if ($log->subject_type || $log->subject_id)
                                    <span class="block max-w-[180px] truncate">{{ class_basename((string) $log->subject_type) ?: '—' }}</span>
                                    <span class="block max-w-[180px] truncate">{{ $log->subject_id }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="max-w-[220px] px-5 py-3 text-slate-600 dark:text-slate-300">{{ $log->description ?: '—' }}</td>
                            <td class="px-5 py-3">
                                @if (! empty($log->properties))
                                    <details>
                                        <summary class="cursor-pointer text-xs font-medium text-indigo-600 dark:text-indigo-400">{{ __('lms_admin.audit.properties') }}</summary>
                                        <pre class="mt-2 max-w-xs overflow-x-auto rounded-lg bg-slate-100 p-2 text-[11px] leading-5 text-slate-600 dark:bg-slate-900 dark:text-slate-300">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </details>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $log->ip ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.audit.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$logs" />
    </x-ui.card>
@endsection
