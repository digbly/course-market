@extends('admin::layouts.app')

@section('content')
    @include('lms::partials.header', ['createUrl' => $abilities['create'] ? route('admin.lms.payment-methods.create') : null])

    <x-ui.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                    <tr>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.name') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.driver') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.position') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.active') }}</th>
                        <th class="px-6 py-3">{{ __('lms_commerce.fields.configured') }}</th>
                        <th class="px-6 py-3 text-right">{{ __('lms_commerce.fields.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($methods as $method)
                        <tr>
                            <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ $method->displayName() }}</td>
                            <td class="px-6 py-4">{{ $payments->label($method->driver) }}</td>
                            <td class="px-6 py-4">{{ $method->position }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge :variant="$method->is_active ? 'emerald' : 'slate'">{{ $method->is_active ? __('lms_commerce.fields.active') : __('lms_commerce.fields.inactive') }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                @php $configured = ($payments->all()[$method->driver] ?? null)?->isConfigured($method) ?? false; @endphp
                                <x-ui.badge :variant="$configured ? 'emerald' : 'amber'">{{ $configured ? __('lms_commerce.fields.configured') : __('lms_commerce.fields.not_configured') }}</x-ui.badge>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($abilities['update'])
                                        <a href="{{ route('admin.lms.payment-methods.edit', $method) }}" class="rounded-lg p-2 text-indigo-500 hover:bg-indigo-500/10" aria-label="{{ __('lms.common.edit') }}"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                                    @endif
                                    @if ($abilities['delete'])
                                        <form method="POST" action="{{ route('admin.lms.payment-methods.destroy', $method) }}" onsubmit="return confirm(@js(__('lms.common.confirm')))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-2 text-rose-500 hover:bg-rose-500/10" aria-label="{{ __('lms.common.delete') }}"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center text-sm text-slate-500">{{ __('lms_commerce.admin.payment_methods.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-ui.pagination :paginator="$methods" />
    </x-ui.card>
@endsection
