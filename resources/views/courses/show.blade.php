@include('layouts.html')

@php
    $courseUrl = route('courses.show', ['id' => $course->id]);

    $showJsonLd = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->name,
            'description' => $course->description,
            'url' => $courseUrl,
            'image' => $course->picture(),
            'teaches' => $course->language,
            'provider' => [
                '@type' => 'EducationalOrganization',
                'name' => 'languageCourses',
                'url' => route('home'),
            ],
            ...($course->level ? ['educationalLevel' => 'CEFR ' . $course->level] : []),
            'inLanguage' => 'pl-PL',
            'offers' => ['@type' => 'Offer', 'category' => $course->price > 0 ? 'Paid' : 'Free', 'price' => $course->price, 'priceCurrency' => 'PLN'],
            'hasCourseInstance' => [
                '@type' => 'CourseInstance',
                'courseMode' => 'online',
                'courseWorkload' => 'PT' . $course->minutes() . 'M',
                'instructor' => $teacher ? [
                    '@type' => 'Person',
                    'name' => $teacher->name,
                ] : null,
            ],
            'syllabusSections' => $lessons->values()->map(fn ($lesson, $i) => [
                '@type' => 'Syllabus',
                'position' => $i + 1,
                'name' => $lesson->title,
                'description' => $lesson->description,
            ])->all(),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Strona główna', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kursy', 'item' => route('courses.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $course->name, 'item' => $courseUrl],
            ],
        ],
    ];

    // The facts printed in the sign-up card fill out a short description.
    $lessonCount = \App\Support\Polish::lessons($lessons->count());
    $courseFacts = ($course->level ? 'Poziom ' . $course->level . ', ' : '') . $lessonCount . ', ' . \App\Support\Polish::hours($course->minutes()) . ' online.';
    $courseSummary = \App\Support\Seo::description(
        $course->description ?: 'Kurs ' . $course->name . ' (' . $course->language . ') w languageCourses.',
        $courseFacts,
        ['Zapisz się online.', 'Sprawdź program i zapisz się.']
    );
    $courseTitle = \App\Support\Seo::title($course->name, ['kurs online z lektorem', 'kurs online', 'kurs']);
    $code = \App\Support\Languages::code($course->language);
    $rhythm = \App\Support\Timetable::rhythm($course);
    $offered = array_map(fn ($start) => $start->toDateString(), $starts);
    $picked = in_array($chosen, $offered, true) ? $chosen : ($offered[0] ?? null);
@endphp

@include('layouts.head', [
    'pageTitle' => $courseTitle,
    'metaDescription' => $courseSummary,
    'metaImage' => $course->picture(),
    'jsonLd' => $showJsonLd,
])

<body>
    @include('layouts.navbar')

    <main id="main-content">
        <div class="lc-shell">
            @include('layouts.breadcrumbs', ['crumbs' => [
                ['label' => 'Kursy', 'url' => route('courses.index')],
                ['label' => $course->name],
            ]])

            @include('layouts.session-error')

            <div class="lc-course-layout">
                <div class="lc-course-head">
                    <h1>{{ $course->name }}</h1>
                    <p class="lc-course-facts lc-course-facts--large">
                        <span><x-flag :language="$course->language" />{{ $course->language }}</span>
                        @if ($course->level)
                            <span><b>{{ $course->level }}</b> {{ $course->levelName() }}</span>
                        @endif
                        @if ($lessons->isNotEmpty())
                            <span>{{ $lessonCount }}, {{ \App\Support\Polish::hours($course->minutes()) }}</span>
                        @endif
                    </p>

                    <figure class="lc-postcard">
                        <x-course-picture :course="$course" sizes="(min-width: 1200px) 740px, 100vw" eager :silent="false" />
                        @if ($course->phrases)
                            <figcaption class="lc-strip">
                                <x-phrase :phrase="$course->phrases[0]" :language="$course->language" />
                                @if ($course->photoKey())
                                    <span class="lc-strip-place">{{ \App\Support\Photos::info($course->photoKey())['place'] }}</span>
                                @endif
                            </figcaption>
                        @endif
                    </figure>
                </div>

                {{-- Second on a phone, beside the text on a wide screen. --}}
                <div class="lc-sidebar">
                    <section class="lc-sidecard" aria-labelledby="enrol-heading">
                        <h2 id="enrol-heading">Zapisz się na kurs</h2>
                        <p class="lc-sidecard-price">{{ \App\Support\Polish::price($course->price) }}@if ($course->price > 0 && $lessons->isNotEmpty())<span>za cały kurs</span>@endif</p>

                        <dl class="lc-facts">
                            @if ($rhythm)
                                <div>
                                    <dt>Zajęcia</dt>
                                    <dd>{{ $rhythm }}</dd>
                                </div>
                            @endif
                            @if ($lessons->isNotEmpty())
                                <div>
                                    <dt>Jedna lekcja</dt>
                                    <dd>{{ $lessons->pluck('minutes')->unique()->implode(' lub ') }} minut</dd>
                                </div>
                            @endif
                            @if ($teacher)
                                <div>
                                    <dt>Prowadzi</dt>
                                    <dd>{{ $teacher->name }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt>Forma zajęć</dt>
                                <dd>Online, z lektorem</dd>
                            </div>
                        </dl>

                        @if ($enrollment)
                            <p>Ten kurs jest już na liście twoich zapisów.</p>
                            <a href="{{ route('user.enrollment', $enrollment->id) }}" class="btn custom-btn">Zobacz swój plan lekcji</a>
                        @elseif ($lessons->isEmpty())
                            <p>Zapisy ruszą, gdy będzie gotowy program.</p>
                        @else
                            {{-- A guest takes the course and the date to the sign-in page and comes back here with them. --}}
                            <form action="{{ Auth::check() ? route('cart.add', ['course_id' => $course->id]) : route('login') }}" method="{{ Auth::check() ? 'POST' : 'GET' }}">
                                @auth
                                    @csrf
                                @else
                                    <input type="hidden" name="kurs" value="{{ $course->id }}">
                                @endauth
                                @if ($starts)
                                    <fieldset class="lc-dates">
                                        <legend>Kiedy zaczynasz?</legend>
                                        @foreach ($starts as $start)
                                            <label class="lc-answer">
                                                <input type="radio" name="{{ Auth::check() ? 'selected_date' : 'termin' }}" value="{{ $start->toDateString() }}" @checked($picked === $start->toDateString())>
                                                <span>{{ \App\Support\Polish::day($start) }}</span>
                                            </label>
                                        @endforeach
                                    </fieldset>
                                @endif
                                <button type="submit" class="btn custom-btn">
                                    {{ Auth::check() ? 'Dodaj do koszyka' : 'Zaloguj się, aby się zapisać' }}
                                    <span class="lc-visually-hidden">na kurs {{ $course->name }}</span>
                                </button>
                            </form>
                            <p class="lc-hint">Inną datę wpiszesz w koszyku.</p>
                            @guest
                                @unless (config('demo.enabled'))
                                    <p class="lc-hint">
                                        Nie masz jeszcze konta?
                                        <a href="{{ route('register') }}">Zarejestruj się</a>.
                                    </p>
                                @endunless
                            @endguest
                        @endif
                    </section>
                </div>

                <div class="lc-prose">
                    <h2>O kursie</h2>
                    <p>{{ $course->description }}</p>
                    @if ($course->placement_hint || $course->level)
                        <div class="lc-note">
                            <h3>Czy to twój poziom?</h3>
                            @if ($course->placement_hint)
                                <p>{{ $course->placement_hint }}</p>
                            @endif
                            <p>
                                @if ($slug = array_search($course->language, \App\Support\PlacementTest::languages(), true))
                                    <a href="{{ route('placement.show', $slug) }}">Sprawdź się w teście z tego języka</a> albo
                                    <a href="{{ route('levels') }}#poziom-{{ $course->level }}">przeczytaj, co oznacza {{ $course->level }}</a>.
                                @elseif ($course->level)
                                    <a href="{{ route('levels') }}#poziom-{{ $course->level }}">Przeczytaj, co oznacza poziom {{ $course->level }}</a>.
                                @endif
                            </p>
                        </div>
                    @endif

                    @if ($course->outcomes)
                        <h2>Po kursie</h2>
                        <ul class="lc-ticks">
                            @foreach ($course->outcomes as $outcome)
                                <li>{{ $outcome }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($course->phrases)
                        <h2>Powiesz między innymi</h2>
                        <ul class="lc-ruled">
                            @foreach ($course->phrases as $phrase)
                                <li><x-phrase :phrase="$phrase" :language="$course->language" /></li>
                            @endforeach
                        </ul>
                    @endif

                    <h2 id="plan-lekcji">Program</h2>
                    @if ($lessons->isEmpty())
                        <div class="lc-empty">
                            <h3>Program w przygotowaniu</h3>
                            <p>Plan tego kursu pojawi się tutaj, zanim ruszą zapisy.</p>
                        </div>
                    @else
                        <ol class="lc-lesson-list">
                            @foreach ($lessons as $lesson)
                                <li>
                                    <div>
                                        <strong @if ($code) lang="{{ $code }}" @endif>{{ $lesson->title }}</strong>
                                        @if ($lesson->description)
                                            <p>{{ $lesson->description }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @if ($teacher)
                        <h2>Prowadzi</h2>
                        <div class="lc-teacher">
                            <x-initials :name="$teacher->name" size="lg" />
                            <div>
                                <h3><a href="{{ route('teachers') }}#lektor-{{ $teacher->id }}">{{ $teacher->name }}</a></h3>
                                @if ($teacher->bio)
                                    <p>{{ $teacher->bio }}</p>
                                @endif
                                @unless (config('demo.enabled'))
                                    <p><a href="mailto:{{ $teacher->email }}">{{ $teacher->email }}</a>@if ($teacher->phone), {{ $teacher->phone }}@endif</p>
                                @endunless
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            @if ($related->isNotEmpty())
                <section class="lc-section" aria-labelledby="related-heading">
                    <div class="lc-section-head">
                        <h2 id="related-heading">{{ $related->every(fn ($other) => $other->language === $course->language) ? 'Inne kursy z tego języka' : 'Zobacz też' }}</h2>
                    </div>
                    <ul class="lc-courses">
                        @foreach ($related as $other)
                            <x-course-row :course="$other" brief />
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </main>

    @include('layouts.footer')
</body>
</html>
