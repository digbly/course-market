@php
    $color = match ($domain ?? 'course') {
        'instructor' => match ($status) {
            'approved' => 'emerald',
            'submitted', 'under_review' => 'amber',
            'rejected', 'suspended' => 'rose',
            default => 'slate',
        },
        'media' => match ($status) {
            'ready' => 'emerald',
            'uploaded', 'queued', 'processing' => 'amber',
            'failed' => 'rose',
            default => 'slate',
        },
        default => match ($status) {
            'approved', 'published' => 'emerald',
            'submitted', 'under_review', 'changes_requested' => 'amber',
            'rejected', 'suspended' => 'rose',
            default => 'slate',
        },
    };
    $classes = match ($color) {
        'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'amber' => 'border-amber-200 bg-amber-50 text-amber-700',
        'rose' => 'border-rose-200 bg-rose-50 text-rose-700',
        default => 'border-slate-200 bg-slate-100 text-slate-600',
    };
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $classes }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ __('lms_catalog.status.'.($domain ?? 'course').'.'.$status) }}
</span>
