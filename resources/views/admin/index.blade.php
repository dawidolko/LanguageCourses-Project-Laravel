{{--
    Admin dashboard (/admin).

    Totals for courses, users and enrolments, a link to each admin section and
    the five newest enrolments. Uses the same shell, cards and table styles as
    the other admin screens.
--}}
@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Panel administratora | languageCourses',
    'metaDescription' => 'Panel administratora: podsumowanie kursów, użytkowników i zapisów.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Panel administratora']]])

        <div class="lc-section-head">
            <p class="lc-eyebrow">Panel administratora</p>
            <h1>Podsumowanie</h1>
            <p>Stan serwisu w liczbach i skróty do zarządzania kursami, użytkownikami i zapisami.</p>
        </div>

        @include('layouts.session-error')

        <section aria-labelledby="admin-stats-heading">
            <h2 id="admin-stats-heading" class="lc-visually-hidden">Liczby</h2>
            <dl class="lc-admin-stats">
                <div class="lc-admin-stat">
                    <dt>Kursy</dt>
                    <dd>
                        <span class="lc-admin-stat-value">{{ $stats['courses'] }}</span>
                        <span class="lc-hint">Lektorów: {{ $stats['teachers'] }}</span>
                    </dd>
                </div>
                <div class="lc-admin-stat">
                    <dt>Użytkownicy</dt>
                    <dd>
                        <span class="lc-admin-stat-value">{{ $stats['users'] }}</span>
                        <span class="lc-hint">Konta z dostępem do serwisu</span>
                    </dd>
                </div>
                <div class="lc-admin-stat">
                    <dt>Zapisy</dt>
                    <dd>
                        <span class="lc-admin-stat-value">{{ $stats['enrollments'] }}</span>
                        <span class="lc-hint">Oczekujące: {{ $stats['pending'] }}</span>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="lc-admin-block" aria-labelledby="admin-sections-heading">
            <h2 id="admin-sections-heading">Sekcje panelu</h2>
            <ul class="lc-admin-links">
                <li>
                    <a href="{{ route('admin.courses') }}" class="lc-admin-link">
                        <span class="lc-feature-icon" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
                        <span>
                            <strong>Edycja kursów</strong>
                            <span>Dodawaj kursy, lekcje i lektorów, zmieniaj opisy i zdjęcia.</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.users') }}" class="lc-admin-link">
                        <span class="lc-feature-icon" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                        <span>
                            <strong>Edycja użytkowników</strong>
                            <span>Zmieniaj dane kont i nadawaj uprawnienia administratora.</span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.enrollment') }}" class="lc-admin-link">
                        <span class="lc-feature-icon" aria-hidden="true"><i class="bi bi-calendar2-check"></i></span>
                        <span>
                            <strong>Zapisy</strong>
                            <span>Przeglądaj zapisy na kursy, zmieniaj ich status i terminy.</span>
                        </span>
                    </a>
                </li>
            </ul>
        </section>

        <section class="lc-admin-block" aria-labelledby="admin-latest-heading">
            <h2 id="admin-latest-heading">Najnowsze zapisy</h2>
            @if ($latestEnrollments->isEmpty())
                <div class="lc-empty">
                    <h3>Brak zapisów</h3>
                    <p>Nikt nie zapisał się jeszcze na żaden kurs.</p>
                </div>
            @else
                <div class="table-responsive" tabindex="0" role="region" aria-label="Najnowsze zapisy, przewiń w poziomie, aby zobaczyć wszystkie kolumny">
                    <table class="table">
                        <caption>Pięć ostatnio utworzonych zapisów na kursy.</caption>
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Użytkownik</th>
                                <th scope="col">Kurs</th>
                                <th scope="col">Data rozpoczęcia</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestEnrollments as $enrollment)
                                @php
                                    $course = optional($enrollment->lessons->first())->course;
                                    $lessonDate = $enrollment->lesson_date
                                        ? \Carbon\Carbon::parse($enrollment->lesson_date)
                                        : null;
                                @endphp
                                <tr>
                                    <th scope="row">
                                        <a href="{{ route('admin.enrollments.edit', $enrollment->id) }}">
                                            #{{ $enrollment->id }}
                                            <span class="lc-visually-hidden">(edytuj zapis)</span>
                                        </a>
                                    </th>
                                    <td>{{ $enrollment->user->name ?? 'Brak danych' }}</td>
                                    <td>{{ $course->name ?? 'Kurs niedostępny' }}</td>
                                    <td>
                                        @if ($lessonDate)
                                            <time datetime="{{ $lessonDate->toDateString() }}">{{ $lessonDate->format('d.m.Y') }}</time>
                                        @else
                                            Brak terminu
                                        @endif
                                    </td>
                                    <td><span class="lc-status">{{ __('status_'.$enrollment->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p><a href="{{ route('admin.enrollment') }}">Zobacz wszystkie zapisy</a></p>
            @endif
        </section>
    </div>
</main>

@include('layouts.footer', ['fixedBottom' => false])
</body>
</html>
