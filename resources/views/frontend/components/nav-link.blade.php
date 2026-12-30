@php
    $label = $item['label'] ?? '';
    $url = $item['url'] ?? null;
    $target = $item['target'] ?? null;

    // Menu destinations may be stored as root-relative paths; keep the active
    // locale prefix on internal links. External links keep opening in a new tab.
    $url = \App\Support\LocaleUrl::localizePath($url);
    $isInternal = \App\Support\LocaleUrl::isInternal($url);
@endphp
@if (! is_string($url) || $url === '')
    <span class="{{ $class }}">{{ $label }}</span>
@elseif ($isInternal)
    <a href="{{ $url }}"@if ($target) target="{{ $target }}"@endif class="{{ $class }}">{{ $label }}</a>
@else
    <a href="{{ $url }}" target="{{ $target ?? '_blank' }}" rel="noreferrer" class="{{ $class }}">{{ $label }}</a>
@endif
