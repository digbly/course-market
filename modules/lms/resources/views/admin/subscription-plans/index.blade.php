@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => $title,
        'createUrl' => $abilities['create'] ? route('admin.lms.subscription-plans.create') : null,
        'createLabel' => __('lms_growth.common.create'),
    ])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.price') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.billing_interval') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.courses') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.community_access') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.position') }}</th>
                        <th class="px-6 py-3">{{ __('lms_growth.fields.status') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($plans as $plan)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $plan->displayName() ?: $plan->id }}</div>
                                <div class="text-xs text-slate-500">{{ $plan->displaySlug() }}</div>
                            </td>
                            <td class="px-6 py-4">{{ lms_money($plan->price) }}</td>
                            <td class="px-6 py-4">
                                {{ $plan->interval_count > 1 ? $plan->interval_count.' × ' : '' }}{{ $plan->intervalLabel() }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($plan->is_all_courses)
                                    <x-ui.badge variant="indigo" size="sm">{{ __('lms_growth.subscription_plans.all_courses') }}</x-ui.badge>
                                @else
                                    {{ $plan->courses_count }}
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $plan->community_access ? __('lms_growth.common.yes') : __('lms_growth.common.no') }}</td>
                            <td class="px-6 py-4">{{ $plan->position }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$plan->isActive() ? 'emerald' : 'slate'" size="sm">
                                    {{ $plan->isActive() ? __('lms_growth.common.active') : __('lms_growth.common.inactive') }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @include('lms::partials.row-actions', [
                                    'editUrl' => $abilities['update'] ? route('admin.lms.subscription-plans.edit', $plan) : null,
                                    'deleteUrl' => $abilities['delete'] ? route('admin.lms.subscription-plans.destroy', $plan) : null,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_growth.subscription_plans.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$plans" />
    </x-ui.card>
@endsection
