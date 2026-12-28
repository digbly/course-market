@extends('frontend.portal-layout', ['portalArea' => 'student', 'authUser' => auth()->user()])

@section('title', __('lms_engagement.profile.title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('lms_engagement.profile.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('lms_engagement.profile.personal') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ lms_route('student.security.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('lms_engagement.security.title') }}
                </a>
                <a href="{{ lms_route('student.notifications.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    {{ __('lms_engagement.notifications.title') }}
                </a>
            </div>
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

        <div class="grid gap-6 lg:grid-cols-3">
            <form
                method="POST"
                action="{{ lms_route('student.profile.update') }}"
                enctype="multipart/form-data"
                class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2"
                x-data="{
                    preview: null,
                    updatePreview(event) {
                        if (this.preview) URL.revokeObjectURL(this.preview);
                        const file = event.target.files?.[0] ?? null;
                        this.preview = file ? URL.createObjectURL(file) : null;
                    },
                }"
            >
                @csrf
                @method('PUT')

                <section class="space-y-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.profile.personal') }}</h2>

                    <div class="flex items-center gap-4">
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-slate-100 text-lg font-semibold text-slate-500">
                            @if ($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-full w-full object-cover" x-show="!preview">
                            @else
                                <span x-show="!preview">{{ mb_strtoupper(mb_substr((string) $user->name, 0, 1)) }}</span>
                            @endif
                            <img x-show="preview" x-cloak :src="preview" alt="{{ $user->name }}" class="h-full w-full object-cover">
                        </span>
                        <div class="min-w-0">
                            <label for="avatar" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.profile.avatar') }}</label>
                            <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" @change="updatePreview($event)" class="block w-full cursor-pointer text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_engagement.profile.avatar_hint') }}</p>
                            @error('avatar')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.profile.name') }}</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @error('name')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.profile.email') }}</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <p class="mt-1 text-xs text-slate-500">{{ __('lms_engagement.profile.email_hint') }}</p>
                            @error('email')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section class="space-y-4 border-t border-slate-100 pt-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.profile.contact') }}</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.profile.phone') }}</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone', $preference->phone) }}" autocomplete="tel" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @error('phone')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="locale" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.profile.locale') }}</label>
                            <select id="locale" name="locale" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                @foreach ($locales as $locale)
                                    <option value="{{ $locale }}" @selected(old('locale', $preference->locale ?? app()->getLocale()) === $locale)>{{ mb_strtoupper($locale) }}</option>
                                @endforeach
                            </select>
                            @error('locale')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="timezone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_engagement.profile.timezone') }}</label>
                            <select id="timezone" name="timezone" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                                @foreach ($timezones as $timezone)
                                    <option value="{{ $timezone }}" @selected(old('timezone', $preference->timezone ?? 'UTC') === $timezone)>{{ $timezone }}</option>
                                @endforeach
                            </select>
                            @error('timezone')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <input type="hidden" name="marketing_opt_out" value="0">
                    <label for="marketing_opt_out" class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                        <input id="marketing_opt_out" type="checkbox" name="marketing_opt_out" value="1" @checked((bool) old('marketing_opt_out', $preference->marketing_opt_out)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30">
                        <span>{{ __('lms_engagement.profile.marketing_opt_out') }}</span>
                    </label>
                </section>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('lms_engagement.profile.save') }}
                    </button>
                </div>
            </form>

            <aside class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('lms_engagement.profile.preferences') }}</h2>
                <p class="text-sm text-slate-600">{{ __('lms_engagement.profile.avatar_hint') }}</p>
                <div class="space-y-2 pt-2">
                    <a href="{{ lms_route('student.reviews.index') }}" class="block rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.reviews.title') }}</a>
                    <a href="{{ lms_route('student.wishlist.index') }}" class="block rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.wishlist.title') }}</a>
                    <a href="{{ lms_route('student.ai-tutor.index') }}" class="block rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('lms_engagement.ai_tutor.title') }}</a>
                </div>
            </aside>
        </div>
    </div>
@endsection
