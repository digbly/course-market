@php
    $switcherLanguages = $switcherLanguages ?? \Digbly\Core\Models\Language::query()->orderBy('id')->get();
    $currentLocale = \App\Support\LocaleUrl::activeLocale();
    $variant = $variant ?? 'inline';
@endphp

@if (\App\Support\LocaleUrl::isPrefixMode() && $switcherLanguages->count() > 1)
    @if ($variant === 'drawer')
        <div class="mt-2 border-t border-slate-100 pt-3">
            <p class="px-3 text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('frontend.language_switcher_label') }}</p>
            <div class="mt-1.5 flex gap-2 px-1" role="group" aria-label="{{ __('frontend.language_switcher_label') }}">
                @foreach ($switcherLanguages as $language)
                    @php $isActive = $language->code === $currentLocale; @endphp
                    <a
                        href="{{ \App\Support\LocaleUrl::switchUrl($language->code) }}"
                        hreflang="{{ $language->code }}"
                        lang="{{ $language->code }}"
                        @if ($isActive) aria-current="true" @endif
                        aria-label="{{ __('frontend.switch_language_to', ['language' => $language->name]) }}"
                        class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl px-3 text-sm font-bold transition-colors {{ $isActive ? 'bg-brand-50 text-brand-700 ring-1 ring-brand-200' : 'text-slate-600 hover:bg-slate-100 hover:text-brand-700' }}"
                    >
                        {{ strtoupper($language->code) }}
                    </a>
                @endforeach
            </div>
        </div>
    @else
        <nav aria-label="{{ __('frontend.language_switcher_label') }}" class="inline-flex items-center gap-0.5 rounded-xl border border-slate-200 bg-white p-0.5">
            @foreach ($switcherLanguages as $language)
                @php $isActive = $language->code === $currentLocale; @endphp
                <a
                    href="{{ \App\Support\LocaleUrl::switchUrl($language->code) }}"
                    hreflang="{{ $language->code }}"
                    lang="{{ $language->code }}"
                    @if ($isActive) aria-current="true" @endif
                    aria-label="{{ __('frontend.switch_language_to', ['language' => $language->name]) }}"
                    class="inline-flex h-8 min-w-9 items-center justify-center rounded-lg px-2 text-xs font-bold uppercase transition-colors {{ $isActive ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-brand-50 hover:text-brand-700' }}"
                >
                    {{ $language->code }}
                </a>
            @endforeach
        </nav>
    @endif
@endif
