@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => $title,
        'createUrl' => $abilities['create'] ? route('admin.lms.promotions.create') : null,
        'createLabel' => __('lms_growth.common.create'),
    ])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.type') }} / {{ __('lms_growth.fields.value') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.starts_at') }} / {{ __('lms_growth.fields.ends_at') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.applies_to') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.priority') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.promotions.stats') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.status') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($promotions as $promotion)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $promotion->name }}</div>
                                <div class="text-xs text-slate-500">{{ $promotion->slug }}</div>
                            </td>
                            <td class="px-6 py-4">
                                {{ __('lms_growth.types.'.$promotion->type) }} ·
                                {{ $promotion->type === 'percent' ? $promotion->value.'%' : lms_money($promotion->value) }}
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <div>{{ $promotion->starts_at?->format('Y-m-d H:i') ?? '—' }}</div>
                                <div class="text-slate-500">{{ $promotion->ends_at?->format('Y-m-d H:i') ?? '—' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <x-ui.badge variant="slate" size="sm">{{ __('lms_growth.applies_to.'.$promotion->applies_to) }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4">{{ $promotion->priority }}</td>
                            <td class="px-6 py-4 text-xs">
                                <div>{{ __('lms_growth.fields.views') }}: {{ $promotion->views_count }}</div>
                                <div>{{ __('lms_growth.fields.conversions') }}: {{ $promotion->conversions_count }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$promotion->isActive() ? 'emerald' : 'slate'" size="sm">
                                    {{ $promotion->isActive() ? __('lms_growth.common.active') : __('lms_growth.common.inactive') }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.lms.promotions.edit', $promotion) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.lms.promotions.destroy', $promotion) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_growth.promotions.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$promotions" />
    </x-ui.card>
@endsection
