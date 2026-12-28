@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header')

    <form method="POST" action="{{ $formAction }}" class="space-y-6">
        @csrf
        @if ($formMethod)
            @method($formMethod)
        @endif

        <x-ui.card class="p-5">
            <div class="max-w-xl">
                <x-ui.input
                    name="name"
                    :label="__('lms_admin.roles.name')"
                    :value="$role?->name ?? ''"
                    :hint="__('lms_admin.roles.name_hint')"
                    maxlength="100"
                    required
                />
                @if ($role)
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('lms_admin.roles.guard') }}: <span class="font-medium">{{ $role->guard_name }}</span>
                    </p>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card class="p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('lms_admin.roles.permissions') }}</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('lms_admin.roles.permissions_hint') }}</p>
                </div>
                @if ($errors->first('permissions'))
                    <p class="text-xs text-rose-500">{{ $errors->first('permissions') }}</p>
                @endif
            </div>

            @if (count($permissionGroups) === 0)
                <div class="mt-5 flex h-28 items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                    {{ __('lms_admin.roles.no_permissions') }}
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($permissionGroups as $group)
                        <div
                            class="rounded-xl border border-slate-200 dark:border-white/10"
                            x-data="{ toggleAll(checked) { this.$el.querySelectorAll('input[type=checkbox]').forEach((el) => { el.checked = checked; }); } }"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/70 px-4 py-2.5 dark:border-white/10 dark:bg-slate-900/40">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">{{ $group['label'] }}</span>
                                    <x-ui.badge variant="slate" size="sm">{{ count($group['permissions']) }}</x-ui.badge>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        @click="toggleAll(true)"
                                        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-medium text-indigo-600 transition hover:bg-indigo-500/10 dark:text-indigo-400"
                                    >
                                        <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                        {{ __('lms_admin.roles.select_all') }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleAll(false)"
                                        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-medium text-slate-500 transition hover:bg-slate-500/10 dark:text-slate-400"
                                    >
                                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                                        {{ __('lms_admin.roles.clear_group') }}
                                    </button>
                                </div>
                            </div>
                            <div class="grid gap-3 px-4 py-4 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($group['permissions'] as $permissionName)
                                    <x-ui.checkbox
                                        name="permissions[]"
                                        :value="$permissionName"
                                        :label="$permissionName"
                                        :checked="in_array($permissionName, $selectedPermissions, true)"
                                        :use-old="false"
                                    />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <x-ui.button :href="route('admin.lms.roles.index')" variant="outline">{{ __('lms_admin.roles.cancel') }}</x-ui.button>
            <x-ui.button type="submit" icon="save">{{ __('lms_admin.roles.save') }}</x-ui.button>
        </div>
    </form>
@endsection
