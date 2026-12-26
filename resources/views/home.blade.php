@include('layouts.html')

@php
    // Structured data for the organisation and the site search box.
    $homeJsonLd = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => 'languageCourses',
            'description' => 'Kursy językowe online z planem lekcji i lektorem znanym przed zapisem.',
            'url' => route('home'),
            'logo' => asset('storage/img/logo.png'),
            ...(config('demo.enabled') ? [] : ['email' => 'languageCourses@contact.com']),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'languageCourses',
            'url' => route('home'),
            'inLanguage' => 'pl-PL',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('courses.index') . '?name={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ];

    // The visible questions and the FAQPage block come from the same list.
    $faq = [
        ['Jak zapisać się na kurs?', 'Zaloguj się, otwórz stronę kursu, wybierz termin i dodaj kurs do koszyka. W koszyku możesz jeszcze zmienić datę, a potem jednym przyciskiem potwierdzasz wszystkie zapisy.'],
        ['Skąd mam wiedzieć, jaki poziom wybrać?', 'Zrób test poziomujący z angielskiego, niemieckiego albo hiszpańskiego. Ma dwanaście pytań i od razu pokazuje poziom oraz kursy, od których warto zacząć. Przy innych językach pomoże opis poziomów i wskazówka na stronie kursu.'],
        ['Czy mogę wybrać własny termin?', 'Tak. Strona kursu podpowiada najbliższe terminy, a w koszyku wskażesz dowolny dzień od dzisiaj do sześciu miesięcy w przód. Pierwsza lekcja odbędzie się w najbliższy dzień zajęć po tej dacie.'],
        ['Co, jeśli lekcja wypada w święto?', 'Plan omija święta i inne dni ustawowo wolne od pracy. Lekcja przesuwa się na następny dzień zajęć, a cały plan z datami zobaczysz w swoim panelu.'],
        ['Czy mogę zrezygnować?', 'Dopóki zapis czeka na zatwierdzenie, wycofasz go jednym przyciskiem w swoim panelu. Później rezygnację zgłasza się lektorowi.'],
        ['Jak zapłacić?', 'Serwis nie pobiera płatności. Zapis pokazuje cenę kursu, ale nie prosi o dane karty ani przelew.'],
    ];
    $homeJsonLd[] = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($qa) => [
            '@type' => 'Question',
            'name' => $qa[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
        ], $faq),
    ];
@endphp

@include('layouts.head', [
    'pageTitle' => 'Kursy językowe online z lektorem - szkoła | languageCourses',
    'metaDescription' => \App\Support\Seo::description(
        'Ucz się angielskiego, niemieckiego i innych języków online. Plan lekcji i lektora poznajesz przed zapisem, a termin wybierasz sam.',
        '',
        ['Sprawdź ofertę kursów i zapisz się.']
    ),
    'jsonLd' => $homeJsonLd,
])

<body>
    @include('layouts.navbar')

    <main id="main-content">
        {{-- HERO: squared notebook paper with a red margin line, and a photograph
             with the sentence one would say in that very place. --}}
        <section class="lc-hero">
            <div class="lc-hero-paper">
                <div class="lc-hero-copy">
                    <h1>Naucz się języka, którego naprawdę użyjesz</h1>
                    <p class="lc-hero-lead">
                        Kursy online z lektorem. Przed zapisem widzisz program, ceny i osobę,
                        która prowadzi zajęcia, a datę rozpoczęcia wybierasz sam.
                    </p>

                    <form class="lc-finder" action="{{ route('courses.index') }}" method="GET" role="search" data-skip-empty aria-label="Szukaj kursu">
                        <div class="lc-field">
                            <label for="finder-language">Jaki język?</label>
                            <select class="form-select" id="finder-language" name="language">
                                <option value="">Dowolny</option>
                                @foreach ($languages as $language => $about)
                                    <option value="{{ $language }}">{{ $language }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lc-field">
                            <label for="finder-level">Jaki poziom?</label>
                            <select class="form-select" id="finder-level" name="level">
                                <option value="">Każdy</option>
                                @foreach ($levels as $code => $level)
                                    <option value="{{ $code }}">{{ $code }} {{ $level['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn custom-btn"><i class="bi bi-search" aria-hidden="true"></i>Pokaż kursy</button>
                    </form>

                    {{-- Counted in the database, so the numbers are always true. --}}
                    @if ($stats['courses'] > 0)
                        <p class="lc-hero-note">
                            W ofercie {{ \App\Support\Polish::count($stats['courses'], 'kurs', 'kursy', 'kursów') }}
                            z {{ $languages->count() }} {{ $languages->count() === 1 ? 'języka' : 'języków' }},
                            razem {{ \App\Support\Polish::lessons($stats['lessons']) }}.
                            Nie znasz swojego poziomu? <a href="{{ route('placement.index') }}">Zrób krótki test</a>.
                        </p>
                    @endif
                </div>
            </div>

            <figure class="lc-hero-photo">
                <x-photo name="hero" sizes="(min-width: 992px) 52vw, 100vw" eager />
                <figcaption class="lc-strip">
                    <x-phrase :phrase="['すみません、この道で合っていますか。', 'Sumimasen, kono michi de atte imasu ka?', 'Przepraszam, czy to dobra droga?']" language="Japoński" />
                    <span class="lc-strip-place">{{ \App\Support\Photos::info('hero')['place'] }}</span>
                </figcaption>
            </figure>
        </section>

        {{-- LANGUAGES --}}
        <section class="lc-section" aria-labelledby="languages-heading">
            <div class="lc-shell">
                <div class="lc-section-head">
                    <h2 id="languages-heading">Od jakiego języka zaczynasz?</h2>
                </div>
                @if ($languages->isEmpty())
                    <div class="lc-empty">
                        <h3>Nie ma jeszcze żadnych kursów</h3>
                        <p>Pracujemy nad ofertą. Zajrzyj ponownie za kilka dni.</p>
                    </div>
                @else
                    <ul class="lc-languages">
                        @foreach ($languages as $language => $about)
                            <li>
                                <a href="{{ route('courses.index', ['language' => $language]) }}">
                                    <x-flag :language="$language" />
                                    <span class="lc-languages-name">{{ $language }}</span>
                                    <span class="lc-languages-levels">
                                        @if ($about['levels']->isNotEmpty())
                                            {{ $about['levels']->count() > 1 ? 'od '.$about['levels']->first().' do '.$about['levels']->last() : $about['levels']->first() }}
                                        @else
                                            {{ \App\Support\Polish::count($about['count'], 'kurs', 'kursy', 'kursów') }}
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- NEAREST STARTS --}}
        @if ($starting->isNotEmpty())
            @php $first = $starting->first(); @endphp
            <section class="lc-section" id="starty" aria-labelledby="starts-heading">
                <div class="lc-shell">
                    <div class="lc-section-head">
                        <h2 id="starts-heading">Najbliższe starty</h2>
                        <p>Terminy pierwszych lekcji. Własną datę ustawisz w koszyku.</p>
                    </div>
                    <div class="lc-starts">
                        <article class="lc-starts-first">
                            <figure class="lc-postcard">
                                <x-course-picture :course="$first['course']" sizes="(min-width: 992px) 560px, 100vw" :silent="false" />
                                @if ($first['course']->phrases)
                                    <figcaption class="lc-strip"><x-phrase :phrase="$first['course']->phrases[0]" :language="$first['course']->language" /></figcaption>
                                @endif
                            </figure>
                            <h3><a href="{{ route('courses.show', $first['course']->id) }}">{{ $first['course']->name }}</a></h3>
                            <p>{{ $first['course']->description }}</p>
                            <p class="lc-starts-when">
                                <time datetime="{{ $first['start']->toIso8601String() }}">{{ \App\Support\Polish::day($first['start']) }}, {{ $first['start']->format('H:i') }}</time>
                                <span class="lc-price">{{ \App\Support\Polish::price($first['course']->price) }}</span>
                            </p>
                        </article>

                        <ul class="lc-starts-list">
                            @foreach ($starting->skip(1) as $item)
                                <li>
                                    <time class="lc-date" datetime="{{ $item['start']->toIso8601String() }}">
                                        <span class="lc-date-day">{{ $item['start']->format('j') }}</span>
                                        <span>{{ $item['start']->locale('pl')->isoFormat('MMM') }}</span>
                                    </time>
                                    <div>
                                        <h3><a href="{{ route('courses.show', $item['course']->id) }}">{{ $item['course']->name }}</a></h3>
                                        <p>{{ $item['course']->level ? 'Poziom '.$item['course']->level.', ' : '' }}{{ $item['start']->locale('pl')->isoFormat('dddd') }} {{ $item['start']->format('H:i') }}, {{ \App\Support\Polish::lessons($item['course']->lessons_count) }}</p>
                                    </div>
                                    <span class="lc-price">{{ \App\Support\Polish::price($item['course']->price) }}</span>
                                </li>
                            @endforeach
                            <li class="lc-starts-all"><a href="{{ route('courses.index') }}">Zobacz wszystkie kursy</a></li>
                        </ul>
                    </div>
                </div>
            </section>
        @endif

        {{-- PLACEMENT: one real question of the test; the answer goes with the visitor to the test itself. --}}
        <section class="lc-section" aria-labelledby="placement-heading">
            <div class="lc-band lc-paper-grid">
                <div class="lc-shell lc-band-inner">
                    <div>
                        <h2 id="placement-heading">Który poziom jest twój?</h2>
                        <p>Dwanaście pytań, około pięciu minut. Dostajesz poziom od A1 do C1, wyjaśnienie każdej odpowiedzi i kursy, od których warto zacząć. Niczego nie zapisujemy.</p>
                        <ul class="lc-inline-links">
                            @foreach (\App\Support\PlacementTest::languages() as $slug => $language)
                                <li><a href="{{ route('placement.show', $slug) }}"><x-flag :language="$language" />{{ $language }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                    <form class="lc-question lc-question--sample" action="{{ route('placement.show', 'angielski') }}" method="GET">
                        <fieldset>
                            <legend>Uzupełnij zdanie: <span lang="en">{{ str_replace('___', '…', $question['sentence']) }}</span></legend>
                            <div class="lc-answers">
                                @foreach ($question['answers'] as $value => $answer)
                                    <label class="lc-answer"><input type="radio" name="p4" value="{{ $value }}"><span lang="en">{{ $answer }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>
                        <button type="submit" class="btn custom-btn">Odpowiedz i przejdź do testu</button>
                    </form>
                </div>
            </div>
        </section>

        {{-- WHAT YOU KNOW BEFORE YOU ENROL, shown on a real course --}}
        @if ($example)
            <section class="lc-section" aria-labelledby="before-heading">
                <div class="lc-shell lc-before">
                    <figure class="lc-before-photo">
                        <x-course-picture :course="$example" sizes="(min-width: 992px) 840px, 100vw" :silent="false" />
                    </figure>
                    <div>
                        <h2 id="before-heading">Co wiesz przed zapisem</h2>
                        <p>Z kim się uczysz, od kiedy i co będzie na każdej lekcji. Tak wygląda początek programu kursu <a href="{{ route('courses.show', $example->id) }}">{{ $example->name }}</a>:</p>
                        <ol class="lc-excerpt">
                            @foreach ($example->lessons->take(3) as $lesson)
                                <li><strong lang="{{ \App\Support\Languages::code($example->language) }}">{{ $lesson->title }}</strong> <span>{{ $lesson->description }}</span></li>
                            @endforeach
                        </ol>
                        <p>
                            @if ($example->teacher) Prowadzi {{ $example->teacher->name }}. @endif
                            Zajęcia: {{ \App\Support\Timetable::rhythm($example) }}. Cały kurs to {{ \App\Support\Polish::hours($example->minutes()) }}, cena {{ \App\Support\Polish::price($example->price) }}.
                        </p>
                        <a href="{{ route('courses.show', $example->id) }}#plan-lekcji" class="btn lc-btn-secondary">Zobacz cały program</a>
                    </div>
                </div>
            </section>
        @endif

        {{-- FAQ --}}
        <section class="lc-section" id="pytania" aria-labelledby="faq-heading">
            <div class="lc-shell lc-split">
                <div class="lc-section-head">
                    <h2 id="faq-heading">Najczęstsze pytania</h2>
                    <p>Zasady w całości opisuje <a href="{{ route('regulamin') }}">regulamin</a>.</p>
                </div>

                <div class="lc-faq">
                    @foreach ($faq as [$asked, $answer])
                        <details>
                            <summary>{{ $asked }}</summary>
                            <div class="lc-faq-body"><p>{{ $answer }}</p></div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    @include('layouts.footer')
</body>
</html>
