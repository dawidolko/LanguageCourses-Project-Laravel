{{--
    Admin dashboard (/admin): the totals, each linking to its section, the
    enrolments that wait for a decision, with the button that makes it, and the
    newest of the others.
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

        <h1>Panel administratora</h1>

        @include('layouts.demo-readonly')
        @include('layouts.session-error')

        <ul class="lc-totals" aria-label="Sekcje panelu">
            @foreach ([
                ['admin.enrollment', $stats['enrollments'], ['zapis', 'zapisy', 'zapisów'], 'Czekają na decyzję: '.$stats['pending']],
                ['admin.courses', $stats['courses'], ['kurs', 'kursy', 'kursów'], \App\Support\Polish::lessons($stats['lessons']).' w programach'],
                ['admin.teachers', $stats['teachers'], ['lektor', 'lektorów', 'lektorów'], 'Dane i opisy na stronie'],
                ['admin.users', $stats['users'], ['konto', 'konta', 'kont'], 'Dane i uprawnienia'],
            ] as [$route, $count, $words, $note])
                <li>
                    <a href="{{ route($route) }}"><b>{{ $count }}</b> {{ \App\Support\Polish::plural($count, ...$words) }}</a>
                    <span>{{ $note }}</span>
                </li>
            @endforeach
        </ul>

        <section class="lc-section" aria-labelledby="admin-pending-heading">
            <h2 id="admin-pending-heading">Czekają na decyzję</h2>
            @if ($pendingEnrollments->isEmpty())
                <p>Wszystkie zapisy są rozpatrzone.</p>
            @else
                <ul class="lc-decisions">
                    @foreach ($pendingEnrollments as $enrollment)
                        <li>
                            <x-avatar :user="$enrollment->user" />
                            <div>
                                <strong>{{ $enrollment->user->name ?? 'Konto usunięte' }}</strong>
                                <span>{{ $enrollment->course()->name ?? 'Kurs niedostępny' }}, od {{ $enrollment->lesson_date->format('d.m.Y') }}</span>
                            </div>
                            <div class="lc-row-actions">
                                <form method="POST" action="{{ route('admin.enrollments.update', $enrollment->id) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="btn btn-info btn-sm">Zatwierdź<span class="lc-visually-hidden"> zapis {{ $enrollment->id }}</span></button>
                                </form>
                                <a class="btn lc-btn-secondary btn-sm" href="{{ route('admin.enrollments.edit', $enrollment->id) }}">Szczegóły<span class="lc-visually-hidden"> zapisu {{ $enrollment->id }}</span></a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="lc-section" aria-labelledby="admin-latest-heading">
            <h2 id="admin-latest-heading">Ostatnio rozpatrzone</h2>
            @if ($latestEnrollments->isEmpty())
                <p>Nie ma jeszcze rozpatrzonych zapisów.</p>
            @else
                @include('admin.enrollments-table', ['enrollments' => $latestEnrollments, 'caption' => 'Najnowsze zapisy, o których już zdecydowano.', 'actions' => false])
                <p><a href="{{ route('admin.enrollment') }}">Zobacz wszystkie zapisy</a></p>
            @endif
        </section>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
