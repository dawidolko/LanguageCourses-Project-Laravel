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

    // FAQPage mirrors the <details> block further down the page. The questions
    // and answers must stay in sync with the visible copy.
    $homeJsonLd[] = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect([
            ['Jak zapisać się na kurs?', 'Załóż konto, otwórz stronę wybranego kursu i dodaj go do koszyka. W koszyku ustawiasz datę rozpoczęcia zajęć, a następnie potwierdzasz zapis.'],
            ['Czy mogę wybrać termin rozpoczęcia zajęć?', 'Tak. W koszyku każdy kurs ma własne pole daty. Możesz wskazać dowolny dzień od dzisiaj do sześciu miesięcy w przód.'],
            ['Jak długo mam dostęp do materiałów?', 'Maksymalny czas uczestnictwa w jednym kursie to sześć miesięcy, chyba że przy kursie zaznaczono inaczej.'],
            ['Czy mogę zrezygnować z kursu?', 'Tak, uczestnictwo możesz zakończyć w dowolnym momencie, informując o tym administrację serwisu.'],
        ])->map(fn ($qa) => [
            '@type' => 'Question',
            'name' => $qa[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
        ])->all(),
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
        {{-- HERO ------------------------------------------------------------
             Squared notebook paper with a red margin line, and a stack of
             flashcards in place of a stock photo. --}}
        <section class="lc-hero lc-paper-grid">
            <div class="lc-shell">
                <div class="lc-hero-inner">
                    <div>
                        <h1>Naucz się języka, którego naprawdę użyjesz</h1>
                        <p class="lc-hero-lead">
                            Kursy online z lektorem. Przed zapisem widzisz plan lekcji
                            i osobę, która prowadzi zajęcia, a datę rozpoczęcia wybierasz sam.
                        </p>

                        <div class="lc-hero-actions">
                            <a href="{{ route('courses.index') }}" class="btn custom-btn">
                                Przeglądaj kursy
                            </a>
                            <a href="#pytania" class="btn lc-btn-secondary">
                                Jak się zapisać
                            </a>
                        </div>

                        {{-- Counted in the database, so the numbers are always true. --}}
                        @if ($stats['courses'] > 0)
                            <dl class="lc-hero-stats">
                                @foreach ([
                                    [$stats['courses'], 'kurs', 'kursy', 'kursów'],
                                    [$stats['lessons'], 'lekcja', 'lekcje', 'lekcji'],
                                    [$stats['teachers'], 'lektor', 'lektorów', 'lektorów'],
                                ] as [$count, $one, $few, $many])
                                    <div>
                                        <dd>{{ $count }}</dd>
                                        <dt>{{ \App\Support\Polish::plural($count, $one, $few, $many) }}</dt>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>

                    {{-- Decorative: the copy beside it already says what this is. --}}
                    <div class="lc-flashcards" aria-hidden="true">
                        <div class="lc-flash">
                            <span class="lc-flash-lang">hiszpański</span>
                            <span class="lc-flash-word" lang="es">Buenos días</span>
                            <span class="lc-flash-meaning">dzień dobry</span>
                        </div>
                        <div class="lc-flash">
                            <span class="lc-flash-lang">niemiecki</span>
                            <span class="lc-flash-word" lang="de">Guten Morgen</span>
                            <span class="lc-flash-meaning">dzień dobry</span>
                        </div>
                        <div class="lc-flash">
                            <span class="lc-flash-lang">angielski, lekcja 1</span>
                            <span class="lc-flash-word" lang="en">Nice to meet you</span>
                            <span class="lc-flash-meaning">miło cię poznać</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- VALUE PROPS ----------------------------------------------------- --}}
        <section class="lc-section">
            <div class="lc-shell">
                <div class="lc-section-head">
                    <h2>Co wiesz przed zapisem</h2>
                    <p>Z kim się uczysz, od kiedy i co będzie na lekcjach.</p>
                </div>

                <ul class="lc-feature-grid">
                    <li class="lc-feature">
                        <span class="lc-feature-icon" aria-hidden="true"><i class="bi bi-person-video3"></i></span>
                        <h3>Zajęcia z lektorem</h3>
                        <p>Każdy kurs prowadzi konkretna osoba, której dane kontaktowe znajdziesz na stronie kursu.</p>
                    </li>
                    <li class="lc-feature">
                        <span class="lc-feature-icon" aria-hidden="true"><i class="bi bi-calendar2-check"></i></span>
                        <h3>Ty wybierasz termin</h3>
                        <p>Datę rozpoczęcia ustalasz sam w koszyku, w oknie do sześciu miesięcy od zapisu.</p>
                    </li>
                    <li class="lc-feature">
                        <span class="lc-feature-icon" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
                        <h3>Jasny plan lekcji</h3>
                        <p>Pełna lista lekcji wraz z opisami jest widoczna zanim zdecydujesz się na zapis.</p>
                    </li>
                </ul>
            </div>
        </section>

        {{-- COURSES --------------------------------------------------------- --}}
        <section class="lc-section" id="oferta">
            <div class="lc-shell">
                <div class="lc-section-head">
                    <h2>Kursy z oferty</h2>
                    <p>Sześć losowo wybranych. Pozostałe są na liście kursów.</p>
                </div>

                <div class="product-grid lc-grid-home">
                    @forelse ($courses as $course)
                        <x-course-card :course="$course" />
                    @empty
                        <div class="lc-empty">
                            <h3>Nie ma jeszcze żadnych kursów</h3>
                            <p>Pracujemy nad nową ofertą. Zajrzyj do nas ponownie za kilka dni.</p>
                            <a href="{{ route('courses.index') }}" class="btn lc-btn-secondary">Przejdź do listy kursów</a>
                        </div>
                    @endforelse
                </div>

                @if ($courses->isNotEmpty())
                    <a href="{{ route('courses.index') }}" class="btn lc-btn-secondary">Zobacz wszystkie kursy</a>
                @endif
            </div>
        </section>

        {{-- FAQ ------------------------------------------------------------- --}}
        <section class="lc-section" id="pytania">
            <div class="lc-shell lc-split">
                <div class="lc-section-head">
                    <h2>Najczęstsze pytania</h2>
                    <p>Zasady w całości opisuje <a href="{{ route('regulamin') }}">regulamin</a>.</p>
                </div>

                <div class="lc-faq">
                    <details>
                        <summary>Jak zapisać się na kurs?</summary>
                        <div class="lc-faq-body">
                            <p>
                                Załóż konto, otwórz stronę wybranego kursu i dodaj go do koszyka.
                                W koszyku ustawiasz datę rozpoczęcia zajęć, a następnie potwierdzasz zapis.
                            </p>
                        </div>
                    </details>

                    <details>
                        <summary>Czy mogę wybrać termin rozpoczęcia zajęć?</summary>
                        <div class="lc-faq-body">
                            <p>
                                Tak. W koszyku każdy kurs ma własne pole daty. Możesz wskazać dowolny
                                dzień od dzisiaj do sześciu miesięcy w przód.
                            </p>
                        </div>
                    </details>

                    <details>
                        <summary>Jak długo mam dostęp do materiałów?</summary>
                        <div class="lc-faq-body">
                            <p>
                                Maksymalny czas uczestnictwa w jednym kursie to sześć miesięcy,
                                chyba że przy kursie zaznaczono inaczej.
                            </p>
                        </div>
                    </details>

                    <details>
                        <summary>Czy mogę zrezygnować z kursu?</summary>
                        <div class="lc-faq-body">
                            <p>
                                Tak, uczestnictwo możesz zakończyć w dowolnym momencie, informując o tym
                                administrację serwisu.
                            </p>
                        </div>
                    </details>
                </div>
            </div>
        </section>
    </main>

    @include('layouts.footer')
</body>
</html>
