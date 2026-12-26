{{-- The small flag of a language. The name of the language always stands next to it, so it is silent. --}}
@props(['language'])

@if ($lcFlag = \App\Support\Languages::flag($language))
    <img {{ $attributes->class('lc-mark') }} src="{{ $lcFlag }}" alt="" width="48" height="32" loading="lazy" decoding="async">
@endif
