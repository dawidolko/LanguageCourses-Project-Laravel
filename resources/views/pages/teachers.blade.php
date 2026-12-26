@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Lektorzy', ['kto prowadzi kursy językowe online', 'kto prowadzi kursy']),
    'metaDescription' => \App\Support\Seo::description(
        'Lektorzy languageCourses: jakich języków uczą, na co zwracają uwagę na lekcjach i które kursy teraz prowadzą.',
        '',
        ['Wybierz osobę i sprawdź program kursu.']
    ),
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Lektorzy']]])

        <div class="lc-section-head">
            <h1>Lektorzy</h1>
            <p>Każdy kurs od pierwszej do ostatniej lekcji prowadzi ta sama osoba.</p>
        </div>

        @if ($teachers->isEmpty())
            <div class="lc-empty">
                <h2>Nie ma jeszcze lektorów z kursami</h2>
                <p>Lista pojawi się razem z pierwszym kursem.</p>
                <a href="{{ route('home') }}" class="btn lc-btn-secondary">Strona główna</a>
            </div>
        @else
            <ul class="lc-people">
                @foreach ($teachers as $teacher)
                    <li id="lektor-{{ $teacher->id }}">
                        <x-initials :name="$teacher->name" size="lg" />
                        <div>
                            <h2>{{ $teacher->name }}</h2>
                            @if ($teacher->bio)
                                <p>{{ $teacher->bio }}</p>
                            @endif
                        </div>
                        <ul class="lc-people-courses" aria-label="Kursy, które prowadzi {{ $teacher->name }}">
                            @foreach ($teacher->courses as $course)
                                <li><a href="{{ route('courses.show', $course->id) }}"><x-flag :language="$course->language" />{{ $course->name }}</a>@if ($course->level)<span>{{ $course->level }}</span>@endif</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
            @if ($teachers->hasPages())
                <nav aria-label="Strony listy lektorów">{{ $teachers->onEachSide(1)->links('vendor.pagination.accessible') }}</nav>
            @endif
        @endif
    </div>
</main>

@include('layouts.footer')
</body>
</html>
