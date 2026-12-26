@include('layouts.html')

@php $anchor = fn (string $language) => \Illuminate\Support\Str::slug($language); @endphp

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Rozmówki w '.$languages->count().' językach', ['zwroty z tłumaczeniem i wymową', 'zwroty z tłumaczeniem']),
    'metaDescription' => \App\Support\Seo::description(
        'Zwroty z kursów językowych z polskim tłumaczeniem, a przy innych alfabetach także z zapisem wymowy. Od kawy i biletu po rozmowę w pracy.',
        '',
        ['Naucz się pierwszych zdań.']
    ),
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Rozmówki']]])

        <div class="lc-section-head">
            <h1>Rozmówki</h1>
            <p>Zdania z naszych kursów. Pierwsze w każdym języku przyda się już pierwszego dnia na miejscu.</p>
        </div>

        @if ($languages->isEmpty())
            <div class="lc-empty">
                <h2>Rozmówki pojawią się z pierwszymi zwrotami</h2>
                <p>Tymczasem zajrzyj do programu kursów.</p>
                <a href="{{ route('courses.index') }}" class="btn custom-btn">Zobacz kursy</a>
            </div>
        @else
            <div class="lc-split lc-split--toc">
                <nav class="lc-toc" aria-labelledby="toc-heading">
                    <h2 id="toc-heading">Wybierz język</h2>
                    <ul class="lc-toc-languages">
                        @foreach ($languages->keys() as $language)
                            <li><a href="#{{ $anchor($language) }}"><x-flag :language="$language" />{{ $language }}</a></li>
                        @endforeach
                    </ul>
                </nav>

                <div class="lc-phrasebook">
                    @foreach ($languages as $language => $courses)
                        <section id="{{ $anchor($language) }}" aria-labelledby="{{ $anchor($language) }}-heading">
                            <h2 id="{{ $anchor($language) }}-heading"><x-flag :language="$language" />{{ $language }}</h2>
                            @foreach ($courses as $course)
                                <p class="lc-phrasebook-source">@if ($course->level)<b>{{ $course->level }}</b> @endif<a href="{{ route('courses.show', $course->id) }}">{{ $course->name }}</a></p>
                                <ul class="lc-ruled">
                                    @foreach ($course->phrases as $phrase)
                                        <li><x-phrase :phrase="$phrase" :language="$language" /></li>
                                    @endforeach
                                </ul>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</main>

@include('layouts.footer')
</body>
</html>
