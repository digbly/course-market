@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => $title,
        'createUrl' => $abilities['create'] ? route('admin.lms.bundles.create') : null,
        'createLabel' => __('lms_growth.common.create'),
    ])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.price') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.courses') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.position') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.status') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($bundles as $bundle)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $bundle->displayName() ?: $bundle->id }}</div>
                                <div class="text-xs text-slate-500">{{ $bundle->displaySlug() }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div>{{ lms_money($bundle->price) }}</div>
                                @if ($bundle->compare_at_price)
                                    <div class="text-xs text-slate-500 line-through">{{ lms_money($bundle->compare_at_price) }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $bundle->courses_count }}</td>
                            <td class="px-6 py-4">{{ $bundle->position }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$bundle->isPublished() ? 'emerald' : 'slate'" size="sm">
                                    {{ __('lms_growth.statuses.'.$bundle->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.lms.bundles.edit', $bundle) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.lms.bundles.destroy', $bundle) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_growth.bundles.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$bundles" />
    </x-ui.card>
@endsection
