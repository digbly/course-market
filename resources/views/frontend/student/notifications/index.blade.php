@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.notifications.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.notifications.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.notifications.unread_count', ['count' => $unreadCount]) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ lms_route('student.notifications.index') }}" class="inline-flex items-center rounded-xl border px-3 py-2 text-sm font-medium {{ $unreadOnly ? 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' : 'border-indigo-600 bg-indigo-600 text-white' }}">
                    {{ __('lms_engagement.notifications.all_notifications') }}
                </a>
                <a href="{{ lms_route('student.notifications.index', ['filter' => 'unread']) }}" class="inline-flex items-center rounded-xl border px-3 py-2 text-sm font-medium {{ $unreadOnly ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    {{ __('lms_engagement.notifications.unread_only') }}
                </a>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ lms_route('student.notifications.read') }}">
                        @csrf
                        <input type="hidden" name="all" value="1">
                        <button type="submit" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            {{ __('lms_engagement.notifications.mark_all_read') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-4 lg:col-span-2">
                @forelse ($notifications as $notification)
                    <article class="rounded-2xl border p-5 shadow-sm {{ $notification->read_at === null ? 'border-indigo-200 bg-indigo-50/40' : 'border-slate-200 bg-white' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($notification->read_at === null)
                                        <span class="inline-flex items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-white">{{ __('lms_engagement.notifications.unread') }}</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-slate-600">{{ __('lms_engagement.notifications.read') }}</span>
                                    @endif
                                    <span class="text-xs text-slate-500">{{ __('lms_engagement.notifications.group') }}: {{ $groupLabels[$notification->group] ?? $notification->group }}</span>
                                    <span class="text-xs text-slate-400">{{ $notification->created_at?->format('Y-m-d H:i') }}</span>
                                </div>
                                <h2 class="mt-2 text-base font-semibold text-slate-900">{{ $notification->title }}</h2>
                                @if ($notification->body)
                                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $notification->body }}</p>
                                @endif
                                @if ($notification->read_at)
                                    <p class="mt-2 text-xs text-slate-400">{{ __('lms_engagement.notifications.read_at') }}: {{ $notification->read_at->format('Y-m-d H:i') }}</p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap gap-2">
                                @if ($notification->url)
                                    <a href="{{ $notification->url }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        {{ __('lms_engagement.common.open') }}
                                    </a>
                                @endif
                                @if ($notification->read_at === null)
                                    <form method="POST" action="{{ lms_route('student.notifications.read') }}">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $notification->getKey() }}">
                                        <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-indigo-500">
                                            {{ __('lms_engagement.notifications.mark_read') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                        {{ __('lms_engagement.notifications.empty') }}
                    </div>
                @endforelse

                @include('frontend.components.pagination', ['paginator' => $notifications])
            </section>

            <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.notifications.preferences_title') }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ __('lms_engagement.notifications.preferences_hint') }}</p>

                <form method="POST" action="{{ lms_route('student.notifications.preferences') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-[1fr_auto_auto] items-center gap-x-3 gap-y-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <span>{{ __('lms_engagement.notifications.group') }}</span>
                        <span>{{ __('lms_engagement.notifications.channels.in_app') }}</span>
                        <span>{{ __('lms_engagement.notifications.channels.email') }}</span>
                    </div>

                    @foreach ($groups as $group => $prefs)
                        <div class="grid grid-cols-[1fr_auto_auto] items-center gap-x-3 gap-y-2 border-t border-slate-100 pt-3 text-sm">
                            <span class="text-slate-700">{{ $groupLabels[$group] ?? $group }}</span>
                            <label class="flex items-center justify-center">
                                <span class="sr-only">{{ ($groupLabels[$group] ?? $group).' '.__('lms_engagement.notifications.channels.in_app') }}</span>
                                <input type="hidden" name="groups[{{ $group }}][in_app]" value="0">
                                <input type="checkbox" name="groups[{{ $group }}][in_app]" value="1" @checked($prefs['in_app']) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30">
                            </label>
                            <label class="flex items-center justify-center">
                                <span class="sr-only">{{ ($groupLabels[$group] ?? $group).' '.__('lms_engagement.notifications.channels.email') }}</span>
                                <input type="hidden" name="groups[{{ $group }}][email]" value="0">
                                <input type="checkbox" name="groups[{{ $group }}][email]" value="1" @checked($prefs['email']) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30">
                            </label>
                        </div>
                    @endforeach

                    <button type="submit" class="mt-2 inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('lms_engagement.notifications.save_preferences') }}
                    </button>
                </form>
            </aside>
        </div>
    </div>
@endsection
