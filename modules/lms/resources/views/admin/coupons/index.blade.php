@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => $title,
        'createUrl' => $abilities['create'] ? route('admin.lms.coupons.create') : null,
        'createLabel' => __('lms_growth.common.create'),
    ])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.code') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.type') }} / {{ __('lms_growth.fields.value') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.applies_to') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.used_count') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.expires_at') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.status') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $coupon->code }}</td>
                            <td class="px-6 py-4">
                                {{ __('lms_growth.types.'.$coupon->type) }} ·
                                {{ $coupon->type === 'percent' ? $coupon->value.'%' : lms_money($coupon->value) }}
                            </td>
                            <td class="px-6 py-4">
                                <x-ui.badge variant="slate" size="sm">{{ __('lms_growth.applies_to.'.$coupon->applies_to) }}</x-ui.badge>
                                @if ($coupon->applies_to === 'courses' && $coupon->courses->isNotEmpty())
                                    <span class="ml-1 text-xs text-slate-500">{{ $coupon->courses->count() }}</span>
                                @endif
                                @if ($coupon->applies_to === 'categories' && $coupon->categories->isNotEmpty())
                                    <span class="ml-1 text-xs text-slate-500">{{ $coupon->categories->count() }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                            <td class="px-6 py-4">{{ $coupon->expires_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$coupon->isActive() ? 'emerald' : 'slate'" size="sm">
                                    {{ $coupon->isActive() ? __('lms_growth.common.active') : __('lms_growth.common.inactive') }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.lms.coupons.edit', $coupon) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.lms.coupons.destroy', $coupon) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_growth.coupons.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$coupons" />
    </x-ui.card>
@endsection
