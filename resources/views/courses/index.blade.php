@include('layouts.html')

@php
    $active = \App\Support\CourseFilters::active($filters);
    $hasFilters = $active !== [];
    $sorted = $filters['sort'] !== 'name';

    /* The address of the list without one filter, for the chips above the results. */
    $without = fn (string $key) => route('courses.index', array_diff_key($active + ($sorted ? ['sort' => $filters['sort']] : []), [$key => true]));
    $labels = [
        'name' => fn ($value) => '„'.$value.'”',
        'language' => fn ($value) => $value,
        'level' => fn ($value) => 'Poziom '.$value,
        'price' => fn ($value) => 'Do '.\App\Support\Polish::price($value),
        'length' => fn ($value) => \App\Models\Course::LENGTHS[$value][0],
    ];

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
        'Pełna lista kursów językowych w languageCourses. Szukaj po języku, poziomie, cenie i długości, sprawdź program i lektora.',
        '',
        ['Wybierz kurs i zapisz się online.']
    ),
    'jsonLd' => $indexJsonLd,
    // Filtered and sorted pages are near-duplicates of the base listing, so
    // the canonical address stays the plain one.
    'canonical' => $hasFilters || $sorted ? route('courses.index') : url()->current(),
    'robots' => $hasFilters || $sorted ? 'noindex, follow' : 'index, follow',
])

<body>
    @include('layouts.navbar')

    <main id="main-content">
        <div class="lc-shell">
            @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Kursy']]])

            <div class="lc-section-head">
                <h1>Kursy językowe</h1>
                <p>Porównaj poziom, liczbę godzin i cenę. Program i lektora znajdziesz na stronie kursu.</p>
            </div>

            <div class="lc-catalogue">
                {{-- FILTERS: a plain GET form, so the choice stays in the address and can be sent to somebody. --}}
                <aside class="lc-filters" aria-labelledby="filter-heading">
                    <details open data-open-wide>
                        <summary><i class="bi bi-sliders" aria-hidden="true"></i><span id="filter-heading">Filtry</span>@if ($hasFilters)<span class="lc-badge">{{ count($active) }}<span class="lc-visually-hidden"> włączone</span></span>@endif</summary>
                        <form action="{{ route('courses.index') }}" method="GET" data-skip-empty>
                            <div class="lc-field">
                                <label for="name">Nazwa kursu</label>
                                <input type="search" name="name" id="name" class="form-control" maxlength="100"
                                       value="{{ $filters['name'] }}" placeholder="np. biznes">
                            </div>

                            <div class="lc-field">
                                <label for="language">Język</label>
                                <select name="language" id="language" class="form-select">
                                    <option value="">Wszystkie języki</option>
                                    @foreach ($languages as $option)
                                        <option value="{{ $option }}" @selected($filters['language'] === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lc-field">
                                <label for="level">Poziom</label>
                                <select name="level" id="level" class="form-select">
                                    <option value="">Każdy poziom</option>
                                    @foreach (\App\Support\Levels::ALL as $code => $level)
                                        <option value="{{ $code }}" @selected($filters['level'] === $code)>{{ $code }} {{ $level['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lc-field">
                                <label for="price">Cena</label>
                                <select name="price" id="price" class="form-select">
                                    <option value="">Dowolna</option>
                                    @foreach (\App\Models\Course::PRICE_LIMITS as $limit)
                                        <option value="{{ $limit }}" @selected($filters['price'] === $limit)>do {{ \App\Support\Polish::price($limit) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lc-field">
                                <label for="length">Długość</label>
                                <select name="length" id="length" class="form-select">
                                    <option value="">Dowolna</option>
                                    @foreach (\App\Models\Course::LENGTHS as $key => [$label])
                                        <option value="{{ $key }}" @selected($filters['length'] === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lc-field">
                                <label for="sort">Kolejność</label>
                                <select name="sort" id="sort" class="form-select">
                                    @foreach (\App\Models\Course::SORTS as $key => $label)
                                        <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <button type="submit" class="btn custom-btn">Pokaż kursy</button>
                        </form>
                    </details>
                    <p class="lc-filters-help">Nie wiesz, jaki poziom wybrać? <a href="{{ route('placement.index') }}">Zrób test</a> albo <a href="{{ route('levels') }}">przeczytaj opis poziomów</a>.</p>
                </aside>

                {{-- RESULTS --}}
                <section aria-labelledby="results-heading">
                    <h2 id="results-heading" class="lc-visually-hidden">Wyniki wyszukiwania</h2>

                    <div class="lc-results-bar">
                        <p role="status">Znaleziono {{ \App\Support\Polish::count($courses->total(), 'kurs', 'kursy', 'kursów') }}.</p>
                        @if ($hasFilters)
                            <ul class="lc-chips" aria-label="Włączone filtry">
                                @foreach ($active as $key => $value)
                                    <li><a href="{{ $without($key) }}">{{ $labels[$key]($value) }}<i class="bi bi-x-lg" aria-hidden="true"></i><span class="lc-visually-hidden">, usuń ten filtr</span></a></li>
                                @endforeach
                                <li class="lc-chips-clear"><a href="{{ route('courses.index') }}">Wyczyść filtry</a></li>
                            </ul>
                        @endif
                    </div>

                    @if ($courses->isEmpty())
                        <div class="lc-empty">
                            @if ($hasFilters)
                                <h3>Żaden kurs nie spełnia wszystkich warunków</h3>
                                <p>Usuń jeden z filtrów powyżej albo zacznij od pełnej listy.</p>
                                <a href="{{ route('courses.index') }}" class="btn custom-btn">Pokaż wszystkie kursy</a>
                            @else
                                <h3>Nie ma tu jeszcze kursów</h3>
                                <p>Zajrzyj ponownie za kilka dni.</p>
                                <a href="{{ route('home') }}" class="btn lc-btn-secondary">Wróć na stronę główną</a>
                            @endif
                        </div>
                    @else
                        <ul class="lc-courses">
                            @foreach ($courses as $course)
                                <x-course-row :course="$course" />
                            @endforeach
                        </ul>
                    @endif

                    @if ($courses->hasPages())
                        <nav aria-label="Strony listy kursów">
                            {{ $courses->onEachSide(1)->appends($active + ($sorted ? ['sort' => $filters['sort']] : []))->links('vendor.pagination.accessible') }}
                        </nav>
                    @endif
                </section>
            </div>
        </div>
    </main>

    @include('layouts.footer')
</body>
</html>
