{{--
    One phrase in the language of a course with its reading (for another
    script) and the Polish translation. The lang attribute gives screen readers
    the right voice.

    Expects: $phrase [text, reading or null, translation], $language (label).
--}}
@props(['phrase', 'language'])

<span {{ $attributes->class('lc-phrase') }}>
    <span class="lc-phrase-text" lang="{{ \App\Support\Languages::code($language) }}" dir="{{ \App\Support\Languages::direction($language) }}">{{ $phrase[0] }}</span>
    @if ($phrase[1])
        <span class="lc-phrase-reading">{{ $phrase[1] }}</span>
    @endif
    <span class="lc-phrase-meaning">{{ $phrase[2] }}</span>
</span>
