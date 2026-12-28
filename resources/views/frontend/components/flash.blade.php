@php
    $flash = $flash ?? [];
    $flashTypes = ['success' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'error' => 'border-rose-200 bg-rose-50 text-rose-800', 'warning' => 'border-amber-200 bg-amber-50 text-amber-900'];
    $hasFlash = false;
    foreach (array_keys($flashTypes) as $type) {
        if (! empty($flash[$type])) {
            $hasFlash = true;
            break;
        }
    }
@endphp

@if ($hasFlash)
    <div class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6" aria-live="polite">
        @foreach ($flashTypes as $flashType => $classes)
            @if (! empty($flash[$flashType]))
                <div
                    role="{{ $flashType === 'success' ? 'status' : 'alert' }}"
                    class="mb-2 flex items-start gap-2 rounded-xl border px-4 py-3 text-sm font-medium {{ $classes }}"
                >
                    @include('frontend.components.icon', ['name' => $flashType === 'success' ? 'check-circle' : 'alert', 'class' => 'mt-0.5 h-4 w-4 shrink-0'])
                    <span>{{ $flash[$flashType] }}</span>
                </div>
            @endif
        @endforeach
    </div>
@endif
