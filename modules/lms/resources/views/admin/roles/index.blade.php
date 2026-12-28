@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'createUrl' => $canUpdate ? route('admin.lms.roles.create') : null,
        'createLabel' => __('lms_admin.roles.create'),
    ])

    <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">{{ __('lms_admin.roles.subtitle') }}</p>

    <form method="GET" action="{{ route('admin.lms.roles.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1">
            <x-ui.input name="search" :value="$search" :placeholder="__('lms_admin.roles.search_placeholder')" />
        </div>
        <x-ui.button type="submit" variant="secondary" icon="search">{{ __('lms_admin.roles.search') }}</x-ui.button>
        @if ($search !== '')
            <x-ui.button :href="route('admin.lms.roles.index')" variant="outline">{{ __('lms_admin.roles.reset') }}</x-ui.button>
        @endif
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('lms_admin.roles.name') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.roles.guard') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.roles.permissions_count') }}</th>
                        <th class="px-5 py-3">{{ __('lms_admin.roles.users_count') }}</th>
                        @if ($canUpdate)
                            <th class="px-5 py-3 text-right">{{ __('lms_admin.common.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($roles as $role)
                        <tr>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $role->name }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <x-ui.badge variant="slate" size="sm">{{ $role->guard_name }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3">
                                <x-ui.badge variant="indigo" size="sm">{{ (int) $role->permissions_count }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3">
                                <x-ui.badge :variant="((int) $role->users_count) > 0 ? 'emerald' : 'slate'" size="sm">{{ (int) $role->users_count }}</x-ui.badge>
                            </td>
                            @if ($canUpdate)
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a
                                            href="{{ route('admin.lms.roles.edit', $role) }}"
                                            aria-label="{{ __('lms_admin.roles.edit') }}"
                                            title="{{ __('lms_admin.roles.edit') }}"
                                            class="rounded-lg p-2 text-indigo-500 transition-colors hover:bg-indigo-500/10 hover:text-indigo-600 dark:text-indigo-400"
                                        >
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.lms.roles.destroy', $role) }}" onsubmit="return confirm(@js(__('lms_admin.roles.delete_confirm', ['role' => $role->name])))">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                aria-label="{{ __('lms_admin.roles.delete') }}"
                                                title="{{ __('lms_admin.roles.delete') }}"
                                                class="rounded-lg p-2 text-rose-500 transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:text-rose-400"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canUpdate ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('lms_admin.roles.empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$roles" />
    </x-ui.card>
@endsection
