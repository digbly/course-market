@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', [
        'title' => __('lms_catalog.admin.categories.title'),
        'createUrl' => ($abilities['create'] ?? false) ? route('admin.lms.categories.create') : null,
    ])

    <form method="GET" action="{{ route('admin.lms.categories.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1">
            <x-ui.input name="search" :value="$search" icon="search" :placeholder="__('lms_catalog.admin.categories.search_placeholder')" />
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms.common.search') }}</x-ui.button>
    </form>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-3">{{ __('lms_catalog.admin.categories.table.name') }}</th>
                                <th class="px-6 py-3">{{ __('lms_catalog.admin.categories.table.parent') }}</th>
                                <th class="px-6 py-3">{{ __('lms_catalog.admin.categories.table.courses') }}</th>
                                <th class="px-6 py-3">{{ __('lms_catalog.admin.categories.table.active') }}</th>
                                <th class="px-6 py-3">{{ __('lms_catalog.admin.categories.table.position') }}</th>
                                <th class="px-6 py-3 text-right">{{ __('lms_catalog.admin.categories.table.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @forelse ($categories as $category)
                                <tr>
                                    <td class="px-6 py-4">
                                        <span class="font-medium text-slate-900 dark:text-white">{{ $category->displayName() }}</span>
                                        @if ($category->image_media_id)
                                            @php $imageUrl = lms_media_url($category->image_media_id); @endphp
                                            @if ($imageUrl)
                                                <img src="{{ $imageUrl }}" alt="" class="h-8 w-8 rounded object-cover" style="margin-left:0.25rem;display:inline-block;vertical-align:middle" />
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $category->parent?->displayName() ?? '—' }}</td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $category->courses_count }}</td>
                                    <td class="px-6 py-4">
                                        <x-ui.badge :variant="$category->is_active ? 'emerald' : 'slate'" size="sm">
                                            {{ $category->is_active ? __('lms.common.yes') : __('lms.common.no') }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $category->position }}</td>
                                    <td class="px-6 py-4">
                                        @include('lms::partials.row-actions', [
                                            'editUrl' => ($abilities['update'] ?? false) ? route('admin.lms.categories.edit', $category) : null,
                                            'deleteUrl' => ($abilities['delete'] ?? false) ? route('admin.lms.categories.destroy', $category) : null,
                                        ])
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms.common.empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <x-ui.pagination :paginator="$categories" />
            </x-ui.card>
        </div>

        <div>
            <x-ui.card class="p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('lms_catalog.admin.categories.tags.title') }}</h2>

                @if ($abilities['create'] ?? false)
                    <form method="POST" action="{{ route('admin.lms.categories.tags.store') }}" class="mb-5 space-y-3">
                        @csrf
                        <x-ui.input name="name" :label="__('lms_catalog.admin.categories.tags.name')" :placeholder="__('lms_catalog.admin.categories.tags.name_placeholder')" />
                        <x-ui.input name="slug" :label="__('lms_catalog.admin.categories.tags.slug')" :placeholder="__('lms_catalog.admin.categories.tags.slug_placeholder')" />
                        <div class="flex justify-end">
                            <x-ui.button type="submit" size="sm">{{ __('lms_catalog.admin.categories.tags.create') }}</x-ui.button>
                        </div>
                    </form>
                @endif

                @if ($tags->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.admin.categories.tags.empty') }}</p>
                @else
                    <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($tags as $tag)
                            <li class="py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ $tag->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $tag->slug }} · {{ $tag->courses_count }} {{ __('lms_catalog.admin.categories.tags.courses') }}</p>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        @if (($abilities['update'] ?? false) || ($abilities['delete'] ?? false))
                                            <details class="relative">
                                                <summary class="cursor-pointer rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800" style="list-style:none" title="{{ __('lms_catalog.admin.categories.tags.edit') }}">
                                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                                </summary>
                                                @if ($abilities['update'] ?? false)
                                                    <form method="POST" action="{{ route('admin.lms.categories.tags.update', $tag) }}" class="mt-2 space-y-2 rounded-xl border border-slate-200 p-3 dark:border-white/10">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="text" name="name" value="{{ $tag->name }}" required maxlength="100" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white" aria-label="{{ __('lms_catalog.admin.categories.tags.name') }}" />
                                                        <input type="text" name="slug" value="{{ $tag->slug }}" maxlength="190" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white" aria-label="{{ __('lms_catalog.admin.categories.tags.slug') }}" />
                                                        <div class="flex justify-end gap-2">
                                                            <x-ui.button type="submit" size="sm" variant="secondary">{{ __('lms_catalog.admin.categories.tags.update') }}</x-ui.button>
                                                        </div>
                                                    </form>
                                                @endif
                                            </details>
                                        @endif

                                        @if ($abilities['delete'] ?? false)
                                            <form method="POST" action="{{ route('admin.lms.categories.tags.destroy', $tag) }}" onsubmit="return confirm(@js(__('lms.common.confirm')))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="{{ __('lms_catalog.admin.categories.tags.delete') }}" title="{{ __('lms_catalog.admin.categories.tags.delete') }}" class="rounded-lg p-2 text-rose-500 transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:text-rose-400">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection
