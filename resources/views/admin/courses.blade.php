@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Kursy - panel administratora | languageCourses',
    'metaDescription' => 'Panel administratora: lista kursów, ich programy i ceny.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Kursy'],
        ]])

        <div class="lc-admin-head">
            <h1>Kursy</h1>
            <a class="btn custom-btn" href="{{ route('admin.createCourse') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Dodaj kurs</a>
        </div>

        @include('layouts.demo-readonly')
        @include('layouts.session-error')
        @include('layouts.validation-error')

        @if ($courses->isEmpty())
            <div class="lc-empty">
                <h2>Nie ma jeszcze kursów</h2>
                <p>Dodaj pierwszy, a potem ułóż jego program.</p>
            </div>
        @else
            <div class="table-responsive lc-table-stack">
                <table class="table">
                    <caption>Wszystkich kursów: {{ $courses->total() }}. Program lekcji zmieniasz po wejściu w edycję.</caption>
                    <thead>
                        <tr>
                            <th scope="col">Kurs</th>
                            <th scope="col">Poziom</th>
                            <th scope="col">Program</th>
                            <th scope="col">Cena</th>
                            <th scope="col">Lektor</th>
                            <th scope="col">Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courses as $course)
                            <tr>
                                <th scope="row" class="lc-row-title">
                                    <span class="lc-who">
                                        <x-course-picture :course="$course" class="lc-thumb" sizes="96px" />
                                        <span>
                                            <a href="{{ route('courses.show', $course->id) }}">{{ $course->name }}</a>
                                            <span class="lc-who-note">{{ $course->language }}</span>
                                        </span>
                                    </span>
                                </th>
                                <td data-label="Poziom">{{ $course->level ?? 'nie podano' }}</td>
                                <td data-label="Program">{{ \App\Support\Polish::lessons($course->lessons_count) }}, {{ \App\Support\Polish::hours($course->minutes()) }}</td>
                                <td data-label="Cena" class="lc-price">{{ \App\Support\Polish::price($course->price) }}</td>
                                <td data-label="Lektor">{{ $course->teacher->name ?? 'nie podano' }}</td>
                                <td class="lc-row-actions-cell">
                                    <div class="lc-row-actions">
                                        <a class="btn btn-info btn-sm" href="{{ route('admin.editCourse', $course->id) }}">Edytuj<span class="lc-visually-hidden"> kurs {{ $course->name }}</span></a>
                                        <form action="{{ route('admin.deleteCourse', ['id' => $course->id]) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Czy na pewno chcesz usunąć ten kurs?')">Usuń<span class="lc-visually-hidden"> kurs {{ $course->name }}</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($courses->hasPages())
                <nav aria-label="Strony listy kursów">
                    {{ $courses->onEachSide(1)->links('vendor.pagination.accessible') }}
                </nav>
            @endif
        @endif
    </div>
</main>

@include('layouts.footer')
</body>
</html>
