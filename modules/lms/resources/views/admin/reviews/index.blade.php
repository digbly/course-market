@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[12rem]">
            <x-ui.select name="status" :label="__('lms_engagement.admin.status')">
                <option value="">{{ __('lms_engagement.admin.all_statuses') }}</option>
                <option value="pending" @selected($filters['status'] === 'pending')>{{ __('lms_engagement.admin.pending') }}</option>
                <option value="approved" @selected($filters['status'] === 'approved')>{{ __('lms_engagement.admin.approved') }}</option>
                <option value="rejected" @selected($filters['status'] === 'rejected')>{{ __('lms_engagement.admin.rejected') }}</option>
                <option value="hidden" @selected($filters['status'] === 'hidden')>{{ __('lms_engagement.admin.hidden') }}</option>
            </x-ui.select>
        </div>
        <div class="min-w-[12rem]">
            <x-ui.select name="course" :label="__('lms_engagement.admin.course')">
                <option value="">{{ __('lms_engagement.admin.all_courses') }}</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->getKey() }}" @selected($filters['course'] === (string) $course->getKey())>{{ $course->displayName() }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="min-w-[8rem]">
            <x-ui.select name="rating" :label="__('lms_engagement.admin.rating')">
                <option value="">{{ __('lms_engagement.admin.all_ratings') }}</option>
                @foreach ([5, 4, 3, 2, 1] as $score)
                    <option value="{{ $score }}" @selected($filters['rating'] === $score)>{{ $score }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="min-w-[14rem] flex-1">
            <x-ui.input name="q" :label="__('lms_engagement.common.search')" :value="$filters['q']" :placeholder="__('lms_engagement.admin.search_placeholder')" />
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_engagement.admin.filter') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.course') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.student') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.rating') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.review') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.submitted_at') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="px-6 py-4 align-top font-medium text-slate-900 dark:text-white">{{ $review->course?->displayName() ?? '—' }}</td>
                            <td class="px-6 py-4 align-top">
                                <p class="text-slate-900 dark:text-white">{{ $review->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $review->user?->email ?? $review->user_id }}</p>
                            </td>
                            <td class="px-6 py-4 align-top">{{ $review->rating }} / 5</td>
                            <td class="max-w-sm px-6 py-4 align-top">
                                @if ($review->title)
                                    <p class="font-medium text-slate-900 dark:text-white">{{ $review->title }}</p>
                                @endif
                                @if ($review->comment)
                                    <p class="mt-1 whitespace-pre-line text-xs text-slate-500 dark:text-slate-400">{{ $review->comment }}</p>
                                @endif
                                @if ($review->instructor_reply)
                                    <p class="mt-2 text-xs text-indigo-600 dark:text-indigo-400">{{ __('lms_engagement.admin.instructor_reply') }}: {{ $review->instructor_reply }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-top">
                                <x-ui.badge :variant="match ($review->status) { 'approved' => 'emerald', 'pending' => 'amber', 'rejected' => 'rose', 'hidden' => 'slate', default => 'slate' }" size="sm">
                                    {{ __('lms_engagement.admin.'.$review->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 align-top text-slate-500 dark:text-slate-400">{{ $review->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-6 py-4 align-top">
                                @if ($abilities['update'])
                                    <div class="space-y-2">
                                        <form method="POST" action="{{ route('admin.lms.reviews.update', $review) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            @method('PUT')
                                            <div class="w-32">
                                                <select name="status" required class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-white/10 dark:bg-slate-900 dark:text-slate-100">
                                                    @foreach (['pending', 'approved', 'rejected', 'hidden'] as $status)
                                                        <option value="{{ $status }}" @selected($review->status === $status)>{{ __('lms_engagement.admin.'.$status) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <input type="text" name="note" maxlength="2000" placeholder="{{ __('lms_engagement.admin.note') }}" class="w-36 rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-white/10 dark:bg-slate-900 dark:text-slate-100">
                                            <x-ui.button type="submit" variant="secondary" size="xs">{{ __('lms_engagement.admin.update_status') }}</x-ui.button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.lms.reviews.destroy', $review) }}" onsubmit="return confirm(@js(__('lms_engagement.admin.delete_review_confirm')))">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="xs">{{ __('lms_engagement.common.delete') }}</x-ui.button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_reviews') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$reviews" />
    </x-ui.card>
@endsection
