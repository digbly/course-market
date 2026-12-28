@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.card class="p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.platform_earnings') }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ lms_money($totals['platform_earnings']) }}</p>
                </x-ui.card>
                <x-ui.card class="p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.instructor_earnings') }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ lms_money($totals['instructor_earnings']) }}</p>
                </x-ui.card>
                <x-ui.card class="p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_commerce.fields.commission_amount') }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ lms_money($totals['commission_amount']) }}</p>
                </x-ui.card>
            </div>

            <x-ui.card class="overflow-hidden">
                <div class="border-b border-slate-200/80 px-5 py-4 dark:border-white/10">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.commissions.snapshots') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.item') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.order') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.instructor') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.base_price') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.commission_rate') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.commission_amount') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.instructor_earnings') }}</th>
                                <th class="px-5 py-3">{{ __('lms_commerce.fields.platform_earnings') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($items as $item)
                                <tr>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-900 dark:text-white">{{ $item->name }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ __('lms_commerce.types.'.$item->item_type) }}
                                            @if ($item->commission_policy)
                                                · {{ __('lms_commerce.fields.source') }}: {{ $item->commission_policy['source'] ?? '—' }}
                                                · {{ __('lms_commerce.fields.bearer') }}: {{ __('lms_commerce.bearers.'.($item->commission_policy['discount_bearer'] ?? 'platform')) }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($item->order)
                                            <a href="{{ route('admin.lms.orders.show', $item->order) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $item->order->number }}</a>
                                            <p class="text-xs text-slate-500">{{ $item->order->status }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">{{ $item->instructor?->name ?? '—' }}</td>
                                    <td class="px-5 py-4">{{ lms_money((int) $item->base_price) }}</td>
                                    <td class="px-5 py-4">{{ $item->commission_rate }}% @if ((int) $item->commission_fixed > 0) + {{ lms_money((int) $item->commission_fixed) }} @endif</td>
                                    <td class="px-5 py-4">{{ lms_money((int) $item->commission_amount) }}</td>
                                    <td class="px-5 py-4">{{ lms_money((int) $item->instructor_earnings) }}</td>
                                    <td class="px-5 py-4">{{ lms_money((int) $item->platform_earnings) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.commissions.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <x-ui.pagination :paginator="$items" />
            </x-ui.card>
        </div>

        <aside class="space-y-5">
            <x-ui.card class="space-y-4 p-5 text-sm">
                <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.commissions.global_settings') }}</h2>
                <form method="POST" action="{{ route('admin.lms.commissions.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <x-ui.input name="commission_rate" type="number" step="0.01" min="0" max="100" :label="__('lms_commerce.fields.commission_rate')" :value="$globalRate" />
                    <x-ui.input name="commission_fixed" type="number" min="0" :label="__('lms_commerce.fields.commission_fixed')" :value="$globalFixed" />
                    @if ($canUpdate)
                        <x-ui.button type="submit" size="sm">{{ __('lms_commerce.actions.save') }}</x-ui.button>
                    @endif
                </form>
                <p class="text-xs text-slate-500">{{ __('lms_commerce.admin.commissions.overrides_note') }}</p>
            </x-ui.card>

            <x-ui.card class="space-y-2 p-5 text-sm">
                <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.commissions.instructor_overrides') }}</h2>
                @forelse ($instructors as $instructor)
                    <p class="flex justify-between gap-2">
                        <span>{{ $instructor->displayName() }}</span>
                        <span class="font-medium">{{ $instructor->commission_rate }}%</span>
                    </p>
                @empty
                    <p class="text-slate-500">{{ __('lms_commerce.empty') }}</p>
                @endforelse
            </x-ui.card>

            <x-ui.card class="space-y-2 p-5 text-sm">
                <h2 class="font-semibold text-slate-900 dark:text-white">{{ __('lms_commerce.admin.commissions.course_overrides') }}</h2>
                @forelse ($courses as $course)
                    <p class="flex justify-between gap-2">
                        <span class="truncate">{{ $course->displayName() }}</span>
                        <span class="font-medium">{{ $course->commission_rate }}%</span>
                    </p>
                @empty
                    <p class="text-slate-500">{{ __('lms_commerce.empty') }}</p>
                @endforelse
            </x-ui.card>
        </aside>
    </div>
@endsection
