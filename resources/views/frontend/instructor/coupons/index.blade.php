@extends('frontend.portal-layout', ['portalArea' => 'instructor', 'authUser' => auth()->user()])

@section('title', $title)

@section('content')
    @php
        $createUrl = \App\Support\Lms\PublicRoute::url('instructor.coupons.create', [], 'instructor/coupons/create');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_growth.instructor_coupons.usage_summary') }}</p>
            </div>
            <a href="{{ $createUrl }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                {{ __('lms_growth.instructor_coupons.create') }}
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('lms_growth.fields.code') }}</th>
                            <th class="px-5 py-3">{{ __('lms_growth.fields.type') }} / {{ __('lms_growth.fields.value') }}</th>
                            <th class="px-5 py-3">{{ __('lms_growth.fields.usage') }}</th>
                            <th class="px-5 py-3">{{ __('lms_growth.fields.courses') }}</th>
                            <th class="px-5 py-3">{{ __('lms_growth.fields.expires_at') }}</th>
                            <th class="px-5 py-3">{{ __('lms_growth.fields.status') }}</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($coupons as $coupon)
                            @php
                                $editUrl = \App\Support\Lms\PublicRoute::url('instructor.coupons.edit', ['coupon' => $coupon->id], 'instructor/coupons/'.$coupon->id.'/edit');
                                $deleteUrl = \App\Support\Lms\PublicRoute::url('instructor.coupons.destroy', ['coupon' => $coupon->id], 'instructor/coupons/'.$coupon->id);
                            @endphp
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $coupon->code }}</td>
                                <td class="px-5 py-4">
                                    {{ __('lms_growth.types.'.$coupon->type) }} ·
                                    {{ $coupon->type === 'percent' ? $coupon->value.'%' : lms_money($coupon->value) }}
                                </td>
                                <td class="px-5 py-4 text-xs">
                                    <div>{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</div>
                                    <div class="text-slate-500">{{ lms_money((int) ($coupon->usages_sum_discount_amount ?? 0)) }}</div>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-600">
                                    @if ($coupon->courses->isNotEmpty())
                                        {{ $coupon->courses->map(fn ($course) => $course->displayName() ?: $course->id)->take(3)->implode(', ') }}
                                        @if ($coupon->courses->count() > 3)
                                            +{{ $coupon->courses->count() - 3 }}
                                        @endif
                                    @else
                                        {{ __('lms_growth.applies_to.instructor') }}
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-xs">{{ $coupon->expires_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $coupon->isActive() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $coupon->isActive() ? __('lms_growth.common.active') : __('lms_growth.common.inactive') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ $editUrl }}" class="rounded-lg p-2 text-indigo-500 hover:bg-indigo-50" aria-label="{{ __('lms_growth.common.edit') }}">
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                        <form method="POST" action="{{ $deleteUrl }}" onsubmit="return confirm(@js(__('lms_growth.common.confirm_delete', ['default' => __('lms_growth.common.delete')])))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-2 text-rose-500 hover:bg-rose-50" aria-label="{{ __('lms_growth.common.delete') }}">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">{{ __('lms_growth.instructor_coupons.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($coupons->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">
                    {{ $coupons->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
