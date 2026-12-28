@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'createUrl' => $abilities['create'] ? route('admin.lms.certificates.templates.create') : null,
        'createLabel' => __('lms_learning.admin.templates.create'),
    ])

    <div class="mb-4">
        <x-ui.button :href="route('admin.lms.certificates.index')" variant="ghost" icon="arrow-left">
            {{ __('lms_learning.admin.certificates.title') }}
        </x-ui.button>
    </div>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_learning.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('lms_learning.fields.title') }}</th>
                        <th class="px-6 py-3">{{ __('lms_learning.fields.is_default') }}</th>
                        <th class="px-6 py-3">{{ __('lms_learning.fields.certificates_count') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($templates as $template)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $template->name }}</td>
                            <td class="px-6 py-4">{{ $template->title }}</td>
                            <td class="px-6 py-4">
                                @if ($template->is_default)
                                    <x-ui.badge variant="indigo" size="sm">{{ __('lms_learning.fields.is_default') }}</x-ui.badge>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $template->certificates_count }}</td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.lms.certificates.templates.edit', $template) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.lms.certificates.templates.destroy', $template) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms.common.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$templates" />
    </x-ui.card>
@endsection
