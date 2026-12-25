@include('layouts.html')

@php
    $hasFilters = $name !== '' || $language !== '';

    $indexJsonLd = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Strona główna', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kursy', 'item' => route('courses.index')],
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Kursy językowe',
            'numberOfItems' => $courses->total(),
            'itemListElement' => $courses->values()->map(fn ($course, $i) => [
                '@type' => 'ListItem',
                'position' => $courses->firstItem() + $i,
                'url' => route('courses.show', ['id' => $course->id]),
                'name' => $course->name,
            ])->all(),
        ],
    ];
@endphp

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Kursy językowe online', ['lista kursów z lektorem', 'lista kursów']),
    'metaDescription' => \App\Support\Seo::description(
        'Pełna lista kursów językowych w languageCourses. Szukaj po nazwie i języku, sprawdź plan lekcji i lektora.',
        '',
        ['Wybierz kurs i zapisz się online.']
    ),
    'jsonLd' => $indexJsonLd,
    // Filtered result pages are near-duplicates of the base listing, so keep
    // the canonical pointed at the unfiltered URL.
    'canonical' => $hasFilters ? route('courses.index') : url()->current(),
    'robots' => $hasFilters ? 'noindex, follow' : 'index, follow',
])

<body>
    @include('layouts.navbar')

    <main id="main-content">
        <div class="lc-shell">
            @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Kursy']]])

            <div class="lc-section-head">
                <h1>Kursy językowe</h1>
                <p class="lc-courses-intro">
                    Wybierz kurs, sprawdź plan lekcji i prowadzącego,
                    a termin rozpoczęcia ustal podczas zapisu.
                </p>
            </div>

            {{-- FILTERS ----------------------------------------------------- --}}
            <section class="lc-filter" aria-labelledby="filter-heading">
                <h2 id="filter-heading" class="lc-visually-hidden">Filtrowanie kursów</h2>

                <form action="{{ route('courses.index') }}" method="GET">
                    <div class="lc-filter-grid">
                        <div class="lc-field">
                            <label for="name">Nazwa kursu</label>
                            <input type="text" name="name" id="name" class="form-control"
                                   value="{{ $name }}"
                                   placeholder="np. angielski dla początkujących">
                        </div>

                        <div class="lc-field">
                            <label for="language">Język</label>
                            <select name="language" id="language" class="form-select">
                                <option value="">Wszystkie języki</option>
                                @foreach ($languages as $option)
                                    <option value="{{ $option }}" @selected($language === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lc-field">
                            <button type="submit" class="btn custom-btn">Filtruj</button>
                        </div>
                    </div>

                    @if ($hasFilters)
                        <p class="lc-filter-clear">
                            <a href="{{ route('courses.index') }}">Wyczyść filtry</a>
                        </p>
                    @endif
                </form>
            </section>

            {{-- RESULTS ----------------------------------------------------- --}}
            <section aria-labelledby="results-heading">
                <h2 id="results-heading" class="lc-visually-hidden">Wyniki wyszukiwania</h2>

                {{-- Announced politely so filtering feedback reaches screen readers. --}}
                <p class="lc-result-count" role="status">
                    Znaleziono {{ \App\Support\Polish::count($courses->total(), 'kurs', 'kursy', 'kursów') }}.
                </p>

                <div class="product-grid lc-grid-list">
                    @forelse ($courses as $course)
                        <x-course-card :course="$course" />
                    @empty
                        <div class="lc-empty">
                            <h3>Brak kursów spełniających kryteria</h3>
                            @if ($hasFilters)
                                <p>Nie znaleźliśmy kursów dla wybranych filtrów. Spróbuj wpisać inną nazwę lub wybrać inny język.</p>
                                <a href="{{ route('courses.index') }}" class="btn custom-btn">Pokaż wszystkie kursy</a>
                            @else
                                <p>W tej chwili nie ma żadnych dostępnych kursów. Zajrzyj do nas ponownie za kilka dni.</p>
                                <a href="{{ route('home') }}" class="btn lc-btn-secondary">Wróć na stronę główną</a>
                            @endif
                        </div>
                    @endforelse
                </div>

                @if ($courses->hasPages())
                    <nav aria-label="Paginacja listy kursów">
                        {{ $courses->onEachSide(1)->withQueryString()->links('vendor.pagination.accessible') }}
                    </nav>
                @endif
            </section>
        </div>
    </main>

    @include('layouts.footer')
</body>
</html>
