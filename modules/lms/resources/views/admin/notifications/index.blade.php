@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[14rem] flex-1">
            <x-ui.input name="q" :label="__('lms_engagement.common.search')" :value="$filters['q']" :placeholder="__('lms_engagement.admin.search_placeholder')" />
        </div>
        <div class="min-w-[10rem]">
            <x-ui.select name="group" :label="__('lms_engagement.admin.group')">
                <option value="">{{ __('lms_engagement.admin.all_groups') }}</option>
                @foreach ($groups as $groupKey => $groupLabel)
                    <option value="{{ $groupKey }}" @selected($filters['group'] === $groupKey)>{{ $groupLabel }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="min-w-[12rem]">
            <x-ui.select name="event" :label="__('lms_engagement.admin.event')">
                <option value="">{{ __('lms_engagement.admin.all_events') }}</option>
                @foreach ($events as $eventKey)
                    <option value="{{ $eventKey }}" @selected($filters['event'] === $eventKey)>{{ $eventKey }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="min-w-[8rem]">
            <x-ui.select name="read" :label="__('lms_engagement.admin.read_state')">
                <option value="">{{ __('lms_engagement.admin.all_read_states') }}</option>
                <option value="unread" @selected($filters['read'] === 'unread')>{{ __('lms_engagement.admin.unread') }}</option>
                <option value="read" @selected($filters['read'] === 'read')>{{ __('lms_engagement.admin.read') }}</option>
            </x-ui.select>
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_engagement.admin.filter') }}</x-ui.button>
    </form>

    @if ($abilities['create'])
        <x-ui.card class="mb-6 p-6">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_engagement.admin.broadcast_title') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_engagement.admin.broadcast_hint') }}</p>

            <form method="POST" action="{{ route('admin.lms.notifications.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="target" :label="__('lms_engagement.admin.target_field')">
                        <option value="all" @selected(old('target', 'all') === 'all')>{{ __('lms_engagement.admin.target_all') }}</option>
                        <option value="user" @selected(old('target') === 'user')>{{ __('lms_engagement.admin.target_user') }}</option>
                    </x-ui.select>
                    <x-ui.input name="user_email" type="email" :label="__('lms_engagement.admin.user_email')" :hint="__('lms_engagement.admin.target_user')" />
                </div>
                <x-ui.input name="title" :label="__('lms_engagement.admin.title_field')" />
                <div>
                    <label for="broadcast-body" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ __('lms_engagement.admin.body_field') }}</label>
                    <textarea id="broadcast-body" name="body" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <x-ui.input name="url" type="text" :label="__('lms_engagement.admin.url')" />
                <x-ui.button type="submit" variant="primary">{{ __('lms_engagement.admin.send_notification') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.user') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.message') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.event') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.group') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.read_state') }}</th>
                        <th class="px-6 py-3">{{ __('lms_engagement.admin.received_at') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($notifications as $notification)
                        <tr>
                            <td class="px-6 py-4 align-top">
                                <p class="font-medium text-slate-900 dark:text-white">{{ $notification->user?->name ?? '—' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $notification->user?->email ?? $notification->user_id }}</p>
                            </td>
                            <td class="max-w-md px-6 py-4 align-top">
                                <p class="font-medium text-slate-900 dark:text-white">{{ $notification->title }}</p>
                                @if ($notification->body)
                                    <p class="mt-1 whitespace-pre-line text-xs text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($notification->body, 200) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 align-top text-xs text-slate-600 dark:text-slate-300">{{ $notification->event }}</td>
                            <td class="px-6 py-4 align-top">
                                <x-ui.badge variant="slate" size="sm">{{ $groups[$notification->group] ?? $notification->group }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4 align-top">
                                @if ($notification->read_at === null)
                                    <x-ui.badge variant="amber" size="sm">{{ __('lms_engagement.admin.unread') }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="emerald" size="sm">{{ __('lms_engagement.admin.read') }}</x-ui.badge>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $notification->read_at->format('Y-m-d H:i') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 align-top text-slate-500 dark:text-slate-400">{{ $notification->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_engagement.admin.no_notifications') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$notifications" />
    </x-ui.card>
@endsection
