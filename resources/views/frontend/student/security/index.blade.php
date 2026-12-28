@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.security.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.security.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.security.current_session') }}</p>
            </div>
            <a href="{{ lms_route('student.notifications.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                {{ __('lms_engagement.security.notifications_link') }}
            </a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.security.password_section') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.security.password_hint') }}</p>

                <form method="POST" action="{{ lms_route('student.security.password') }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.security.current_password') }}</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        @error('current_password')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.security.new_password') }}</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        @error('password')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.security.confirm_password') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    </div>

                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('lms_engagement.security.update_password') }}
                    </button>
                </form>
            </section>

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.security.current_session') }}</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">{{ __('lms_engagement.security.current_ip') }}</dt>
                            <dd class="font-medium text-slate-800">{{ $currentIp ?: '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="shrink-0 text-slate-500">{{ __('lms_engagement.security.current_device') }}</dt>
                            <dd class="max-w-[14rem] truncate font-medium text-slate-800" title="{{ $currentUserAgent }}">{{ $currentUserAgent ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.security.history_section') }}</h2>

                    @if ($histories->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">{{ __('lms_engagement.security.no_history') }}</p>
                    @else
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="py-2 pr-3">{{ __('lms_engagement.security.ip') }}</th>
                                        <th class="py-2 pr-3">{{ __('lms_engagement.security.user_agent') }}</th>
                                        <th class="py-2 pr-3">{{ __('lms_engagement.security.logged_in_at') }}</th>
                                        <th class="py-2">{{ __('lms_engagement.security.logged_out_at') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($histories as $history)
                                        <tr>
                                            <td class="py-2.5 pr-3 align-top text-slate-700">{{ $history->ip ?: '—' }}</td>
                                            <td class="max-w-[12rem] truncate py-2.5 pr-3 align-top text-slate-600" title="{{ $history->user_agent }}">{{ $history->user_agent ?: '—' }}</td>
                                            <td class="whitespace-nowrap py-2.5 pr-3 align-top text-slate-600">{{ $history->logged_in_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                            <td class="whitespace-nowrap py-2.5 align-top text-slate-600">{{ $history->logged_out_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
