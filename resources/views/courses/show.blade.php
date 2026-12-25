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
            'image' => asset('storage/img/' . $course->path),
            'teaches' => $course->language,
            'provider' => [
                '@type' => 'EducationalOrganization',
                'name' => 'languageCourses',
                'url' => route('home'),
            ],
            'hasCourseInstance' => [
                '@type' => 'CourseInstance',
                'courseMode' => 'online',
                'courseWorkload' => 'P6M',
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
    $courseFacts = 'Język: ' . $course->language . ', ' . $lessonCount . ', zajęcia online, dostęp do 6 miesięcy.';
    $courseSummary = \App\Support\Seo::description(
        $course->description ?: 'Kurs ' . $course->name . ' (' . $course->language . ') w languageCourses.',
        $courseFacts,
        ['Zapisz się online.', 'Sprawdź plan lekcji i zapisz się.']
    );
    $courseTitle = \App\Support\Seo::title($course->name, ['kurs online z lektorem', 'kurs online', 'kurs']);

    // Intrinsic size of the course photo, so the page reserves its space.
    $courseImage = storage_path('app/public/img/' . $course->path);
    [$courseImageWidth, $courseImageHeight] = (is_file($courseImage) ? @getimagesize($courseImage) : null) ?: [null, null];
@endphp

@include('layouts.head', [
    'pageTitle' => $courseTitle,
    'metaDescription' => $courseSummary,
    'metaImage' => 'storage/img/' . $course->path,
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

                    <figure class="lc-course-figure">
                        <img src="{{ asset('storage/img/' . $course->path) }}"
                             alt=""
                             @if ($courseImageWidth) width="{{ $courseImageWidth }}" height="{{ $courseImageHeight }}" @endif
                             fetchpriority="high">
                    </figure>
                </div>

                {{-- Second on a phone, beside the text on a wide screen. --}}
                <div class="lc-sidebar">
                    <div class="lc-sidecard">
                        <h2>Zapisz się na kurs</h2>

                        <dl class="lc-facts">
                            <div>
                                <dt>Język</dt>
                                <dd>{{ $course->language }}</dd>
                            </div>
                            <div>
                                <dt>Liczba lekcji</dt>
                                <dd>{{ $lessons->count() }}</dd>
                            </div>
                            @if ($teacher)
                                <div>
                                    <dt>Prowadzi</dt>
                                    <dd>{{ $teacher->name }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt>Forma zajęć</dt>
                                <dd>Online</dd>
                            </div>
                            <div>
                                <dt>Czas dostępu</dt>
                                <dd>do 6 miesięcy</dd>
                            </div>
                        </dl>

                        @if (Auth::check())
                            <form action="{{ route('cart.add', ['course_id' => $course->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn custom-btn">
                                    Dodaj do koszyka
                                    <span class="lc-visually-hidden">kurs {{ $course->name }}</span>
                                </button>
                            </form>
                            <p class="lc-hint">Termin rozpoczęcia zajęć wybierzesz w koszyku.</p>
                        @else
                            <a href="{{ route('login') }}" class="btn custom-btn">
                                Zaloguj się, aby się zapisać
                                <span class="lc-visually-hidden">na kurs {{ $course->name }}</span>
                            </a>
                            @unless (config('demo.enabled'))
                            <p class="lc-hint">
                                Nie masz jeszcze konta?
                                <a href="{{ route('register') }}">Zarejestruj się</a>.
                            </p>
                            @endunless
                        @endif
                    </div>
                </div>

                <div class="lc-prose">
                    <h2>Opis kursu</h2>
                    <p>{{ $course->description }}</p>

                    <h2 id="plan-lekcji">Plan lekcji</h2>
                    @if ($lessons->isEmpty())
                        <div class="lc-empty">
                            <h3>Plan lekcji w przygotowaniu</h3>
                            <p>Szczegółowy program tego kursu pojawi się wkrótce. W razie pytań napisz do prowadzącego.</p>
                        </div>
                    @else
                        <ol class="lc-lesson-list">
                            @foreach ($lessons as $lesson)
                                <li>
                                    <div>
                                        <strong>{{ $lesson->title }}</strong>
                                        @if ($lesson->description)
                                            <p>{{ $lesson->description }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @if ($teacher)
                        <h2>Prowadzący</h2>
                        <dl class="lc-facts lc-facts--open">
                            <div>
                                <dt>Lektor</dt>
                                <dd>{{ $teacher->name }}</dd>
                            </div>
                            <div>
                                <dt>E-mail</dt>
                                <dd><a href="mailto:{{ $teacher->email }}">{{ $teacher->email }}</a></dd>
                            </div>
                            @if ($teacher->phone)
                                <div>
                                    <dt>Telefon</dt>
                                    <dd>{{ $teacher->phone }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                </div>
            </div>
        </div>
    </main>

    @include('layouts.footer')
</body>
</html>
