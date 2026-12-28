@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['title' => __('lms_catalog.admin.media.title')])

    @php
        $formatSize = fn (int $bytes): string => $bytes >= 1048576
            ? number_format($bytes / 1048576, 2).' MB'
            : ($bytes >= 1024 ? number_format($bytes / 1024, 1).' KB' : $bytes.' B');
        $statusVariant = fn (string $status): string => match ($status) {
            'ready' => 'emerald',
            'uploaded', 'processing' => 'amber',
            'failed' => 'rose',
            'deleted' => 'slate',
            default => 'indigo',
        };
    @endphp

    <form method="GET" action="{{ route('admin.lms.media.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$filters['search']" icon="search" :placeholder="__('lms_catalog.admin.media.search_placeholder')" />
        </div>
        <div class="w-40">
            <x-ui.select name="type" :label="__('lms_catalog.admin.media.filters.type')">
                <option value="">{{ __('lms_catalog.admin.media.filters.all_types') }}</option>
                @foreach ($types as $typeOption)
                    <option value="{{ $typeOption }}" @selected($filters['type'] === $typeOption)>
                        {{ __('lms_catalog.status.media_type.'.$typeOption) }}
                    </option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-44">
            <x-ui.select name="status" :label="__('lms_catalog.admin.media.filters.status')">
                <option value="">{{ __('lms_catalog.admin.media.filters.all_statuses') }}</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>
                        {{ __('lms_catalog.status.media.'.$statusOption) }}
                    </option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-56">
            <x-ui.input name="owner" :value="$filters['owner']" :placeholder="__('lms_catalog.admin.media.filters.owner_placeholder')" />
        </div>
        <x-ui.button type="submit" variant="secondary">{{ __('lms_catalog.admin.media.filters.apply') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.preview') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.title') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.type') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.owner') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.size') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.status') }}</th>
                        <th class="px-6 py-3">{{ __('lms_catalog.admin.media.table.created_at') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_catalog.admin.media.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($media as $asset)
                        @php
                            $assetUrl = $asset->status !== 'deleted' ? $asset->url() : null;
                            $isImage = $asset->type === 'image';
                        @endphp
                        <tr>
                            <td class="px-6 py-4">
                                <div class="flex h-14 w-24 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-900/40">
                                    @if ($isImage && $assetUrl && $asset->status !== 'deleted')
                                        <img src="{{ $assetUrl }}" alt="{{ $asset->title }}" class="h-full w-full object-cover" />
                                    @else
                                        <i data-lucide="file-text" class="h-5 w-5 text-slate-400"></i>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900 dark:text-white">{{ $asset->title }}</p>
                                <p class="text-xs text-slate-500">{{ $asset->original_name }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <x-ui.badge size="sm">{{ __('lms_catalog.status.media_type.'.$asset->type) }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @if ($asset->owner)
                                    <p class="text-slate-900 dark:text-white">{{ $asset->owner->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $asset->owner->email }}</p>
                                @else
                                    <span class="text-slate-500">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $formatSize((int) $asset->size) }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$statusVariant($asset->status)" size="sm">
                                    {{ __('lms_catalog.status.media.'.$asset->status) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-300">{{ $asset->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($assetUrl)
                                        <a href="{{ $assetUrl }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('lms_catalog.admin.media.download') }}" title="{{ __('lms_catalog.admin.media.download') }}" class="rounded-lg p-2 text-indigo-500 transition-colors hover:bg-indigo-500/10 hover:text-indigo-600 dark:text-indigo-400">
                                            <i data-lucide="external-link" class="h-4 w-4"></i>
                                        </a>
                                    @endif

                                    @if (($abilities['delete'] ?? false) && $asset->status !== 'deleted')
                                        <form method="POST" action="{{ route('admin.lms.media.destroy', $asset) }}" onsubmit="return confirm(@js(__('lms.common.confirm')))" class="flex items-center gap-2">
                                            @csrf
                                            @method('DELETE')
                                            <label class="flex cursor-pointer items-center gap-1 text-[11px] text-slate-500">
                                                <input type="checkbox" name="force" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600" />
                                                {{ __('lms_catalog.admin.media.force_delete') }}
                                            </label>
                                            <button type="submit" aria-label="{{ __('lms_catalog.admin.media.delete') }}" title="{{ __('lms_catalog.admin.media.delete') }}" class="rounded-lg p-2 text-rose-500 transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:text-rose-400">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms.common.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$media" />
    </x-ui.card>
@endsection
