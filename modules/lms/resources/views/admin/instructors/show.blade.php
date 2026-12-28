@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => $instructor->displayName(),
        'createUrl' => route('admin.lms.instructors.index'),
        'createLabel' => __('lms_catalog.admin.instructors.detail.back'),
    ])

    @php
        $statusVariant = match ($instructor->status) {
            'approved' => 'emerald',
            'submitted', 'under_review' => 'amber',
            'rejected', 'suspended' => 'rose',
            default => 'slate',
        };
        $actionLabels = [
            'approve' => 'approve',
            'reject' => 'reject',
            'suspend' => 'suspend',
            'resume' => 'resume',
            'under_review' => 'under_review',
            'note' => 'note',
        ];
        $payment = is_array($paymentDetails) ? $paymentDetails : [];
    @endphp

    <div class="mb-4 flex items-center gap-3">
        <x-ui.badge :variant="$statusVariant" dot>{{ __('lms_catalog.status.instructor.'.$instructor->status) }}</x-ui.badge>
        <span class="text-sm text-slate-500">{{ $instructor->slug }}</span>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.instructors.detail.profile') }}</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.display_name') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->display_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.slug') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->slug }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.headline') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->headline ?: __('lms_catalog.admin.instructors.detail.not_provided') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.expertise') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->expertise ?: __('lms_catalog.admin.instructors.detail.not_provided') }}</dd>
                    </div>
                    <div style="grid-column: span 2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.bio') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100" style="white-space: pre-line">{{ $instructor->bio ?: __('lms_catalog.admin.instructors.detail.not_provided') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.organization') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">
                            {{ $instructor->is_organization ? ($instructor->organization_name ?: __('lms.common.yes')) : __('lms.common.no') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.commission_rate') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">
                            {{ $instructor->commission_rate !== null ? $instructor->commission_rate.'%' : __('lms_catalog.admin.instructors.detail.not_provided') }}
                        </dd>
                    </div>
                    <div style="grid-column: span 2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.social_links') }}</dt>
                        <dd class="mt-1 flex flex-wrap gap-3 text-sm">
                            @forelse ((array) ($instructor->social_links ?? []) as $network => $url)
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline dark:text-indigo-400">
                                    {{ __('lms_catalog.instructor.apply.fields.'.$network) }}
                                </a>
                            @empty
                                <span class="text-slate-500">{{ __('lms_catalog.admin.instructors.detail.not_provided') }}</span>
                            @endforelse
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.instructors.detail.account') }}</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.user') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->user?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.email') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->user?->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.submitted_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->submitted_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.reviewed_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->reviewed_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.approved_at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $instructor->approved_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.rating') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ number_format((float) $instructor->rating_avg, 2) }} ({{ $instructor->rating_count }})</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.instructors.detail.payment_details') }}</h2>

                @if ($canViewPayments)
                    @if ($payment !== [])
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.bank_name') }}</dt>
                                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $payment['bank_name'] ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.account_name') }}</dt>
                                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $payment['account_name'] ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.account_number') }}</dt>
                                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ $payment['account_number'] ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.detail.payment_notes') }}</dt>
                                <dd class="mt-1 text-sm text-slate-900 dark:text-slate-100">{{ ($payment['notes'] ?? '') ?: '—' }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.instructors.detail.payment_empty') }}</p>
                    @endif
                @else
                    <x-ui.alert variant="warning">{{ __('lms_catalog.admin.instructors.detail.payment_restricted') }}</x-ui.alert>
                @endif
            </x-ui.card>

            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.instructors.history.title') }}</h2>
                @if ($instructor->histories->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.instructors.history.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200/80 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10">
                                <tr>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.instructors.history.when') }}</th>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.instructors.history.change') }}</th>
                                    <th class="py-2 pr-3">{{ __('lms_catalog.admin.instructors.history.actor') }}</th>
                                    <th class="py-2">{{ __('lms_catalog.admin.instructors.history.note') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                                @foreach ($instructor->histories as $history)
                                    @php
                                        $changes = (array) ($history->changes ?? []);
                                        $actionKey = (string) ($changes['action'] ?? '');
                                        $label = $actionKey !== '' && \Illuminate\Support\Facades\Lang::has('lms_catalog.admin.instructors.history.'.$actionKey)
                                            ? __('lms_catalog.admin.instructors.history.'.$actionKey)
                                            : __('lms_catalog.admin.instructors.history.status_changed', [
                                                'from' => __('lms_catalog.status.instructor.'.($changes['status']['from'] ?? 'draft')),
                                                'to' => __('lms_catalog.status.instructor.'.($changes['status']['to'] ?? 'draft')),
                                            ]);
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $history->created_at?->format('Y-m-d H:i') }}</td>
                                        <td class="py-2 pr-3 font-medium text-slate-900 dark:text-white">
                                            {{ $label }}
                                            @if (! empty($changes['status']['to']))
                                                <span class="block text-xs text-slate-500">
                                                    {{ __('lms_catalog.status.instructor.'.($changes['status']['to'] ?? 'draft')) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2 pr-3 text-slate-600 dark:text-slate-300">{{ $history->actor?->name ?? '—' }}</td>
                                        <td class="py-2 text-slate-600 dark:text-slate-300">{{ $history->note ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-5">
            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.instructors.moderation.title') }}</h2>

                @if (! empty($instructor->review_notes))
                    <div class="mb-4 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-sm text-slate-700 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-200">
                        <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.instructors.moderation.note') }}</p>
                        <p style="white-space: pre-line">{{ $instructor->review_notes }}</p>
                    </div>
                @endif

                @if (($abilities['update'] ?? false) && $allowedActions !== [])
                    <form method="POST" action="{{ route('admin.lms.instructors.update', $instructor) }}" class="space-y-4"
                          onsubmit="return confirm(@js(__('lms_catalog.admin.instructors.moderation.confirm')))">
                        @csrf
                        @method('PUT')

                        <x-ui.select name="action" :label="__('lms_catalog.admin.instructors.moderation.action')" required>
                            @foreach ($allowedActions as $allowedAction)
                                <option value="{{ $allowedAction }}" @selected(old('action') === $allowedAction)>
                                    {{ __('lms_catalog.admin.instructors.moderation.actions.'.$allowedAction) }}
                                </option>
                            @endforeach
                        </x-ui.select>

                        @include('lms::partials.textarea', [
                            'name' => 'reason',
                            'label' => __('lms_catalog.admin.instructors.moderation.reason'),
                            'value' => old('reason', ''),
                            'rows' => 3,
                        ])

                        @include('lms::partials.textarea', [
                            'name' => 'note',
                            'label' => __('lms_catalog.admin.instructors.moderation.note'),
                            'value' => old('note', ''),
                            'rows' => 3,
                        ])

                        <div class="flex justify-end">
                            <x-ui.button type="submit">{{ __('lms_catalog.admin.instructors.moderation.submit') }}</x-ui.button>
                        </div>
                    </form>
                @elseif ($allowedActions === [])
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.instructors.moderation.no_actions') }}</p>
                @else
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.instructors.detail.payment_restricted') }}</p>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection
