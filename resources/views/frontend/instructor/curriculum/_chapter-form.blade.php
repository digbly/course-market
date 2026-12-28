@php
    $isEdit = $chapter !== null && $chapter->exists;
    $formAction = $isEdit
        ? lms_route('instructor.chapters.update', $chapter)
        : lms_route('instructor.chapters.store', $course);
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($locales as $index => $code)
            @php
                $translation = $isEdit ? $chapter->getTranslation($code, false) : null;
                $titleValue = old('translations.'.$index.'.title', $translation?->title ?? '');
                $descriptionValue = old('translations.'.$index.'.description', $translation?->description ?? '');
            @endphp
            <div class="space-y-3 rounded-2xl border border-slate-200 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ $code }}</p>
                <input type="hidden" name="translations[{{ $index }}][locale]" value="{{ $code }}" />
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.chapters.form_title') }}</span>
                    <input type="text" name="translations[{{ $index }}][title]" @if ($index === 0) required @endif value="{{ $titleValue }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.curriculum.chapters.form_description') }}</span>
                    <textarea name="translations[{{ $index }}][description]" rows="2" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $descriptionValue }}</textarea>
                </label>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <input type="hidden" name="is_published" value="0" />
            <label class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $isEdit ? $chapter->is_published : true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30" />
                <span>{{ __('lms_catalog.instructor.curriculum.chapters.published') }}</span>
            </label>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="this.closest('details')?.removeAttribute('open')" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.curriculum.chapters.cancel') }}</button>
            <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">{{ $submitLabel ?? __('lms_catalog.instructor.curriculum.chapters.save') }}</button>
        </div>
    </div>
</form>
