{{--
    Confirmation of one enrolment, made to be printed on one sheet. It is a
    sample and says so on the screen and on paper, because the school does not
    exist.
--}}
@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Potwierdzenie zapisu '.$enrollment->id.' | languageCourses',
    'metaDescription' => 'Potwierdzenie zapisu na kurs, do wydruku.',
    'robots' => 'noindex, nofollow',
])

<body class="lc-print-page">
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Moje kursy', 'url' => route('user.profile')],
            ['label' => $course->name, 'url' => route('user.enrollment', $enrollment->id)],
            ['label' => 'Potwierdzenie'],
        ]])

        <div class="lc-row-actions lc-no-print lc-sheet-actions">
            <button type="button" class="btn custom-btn" data-print hidden><i class="bi bi-printer" aria-hidden="true"></i>Drukuj</button>
            <a class="btn lc-btn-secondary" href="{{ route('user.enrollment', $enrollment->id) }}">Wróć do planu</a>
        </div>

        <article class="lc-sheet">
            <p class="lc-sheet-sample">Wzór. Ten dokument jest przykładem i niczego nie poświadcza.</p>
            <header>
                <h1>Potwierdzenie zapisu na kurs</h1>
                <p>languageCourses, zapis numer {{ $enrollment->id }}{{ $enrollment->created_at ? ' z '.$enrollment->created_at->timezone(\App\Support\Timetable::ZONE)->format('d.m.Y') : '' }}</p>
            </header>

            <dl class="lc-sheet-facts">
                <div><dt>Uczestnik</dt><dd>{{ $enrollment->user->name }}</dd></div>
                <div><dt>Kurs</dt><dd>{{ $course->name }}{{ $course->level ? ' ('.$course->level.')' : '' }}</dd></div>
                <div><dt>Prowadzi</dt><dd>{{ $course->teacher->name ?? 'lektor szkoły' }}</dd></div>
                <div><dt>Wymiar</dt><dd>{{ \App\Support\Polish::lessons(count($plan)) }}, {{ \App\Support\Polish::hours($enrollment->lessons->sum('minutes')) }}, online</dd></div>
                <div><dt>Termin</dt><dd>od {{ $plan[0]['start']->format('d.m.Y') }} do {{ end($plan)['start']->format('d.m.Y') }}</dd></div>
                <div><dt>Status zapisu</dt><dd>{{ __('status_'.$enrollment->status) }}</dd></div>
                <div><dt>Cena</dt><dd>{{ \App\Support\Polish::price($enrollment->price) }}. Serwis nie pobiera płatności.</dd></div>
            </dl>

            <h2>Plan lekcji</h2>
            <table class="lc-sheet-plan">
                <thead><tr><th scope="col">Data</th><th scope="col">Godzina</th><th scope="col">Temat</th></tr></thead>
                <tbody>
                    @foreach ($plan as $entry)
                        <tr>
                            <td>{{ $entry['start']->format('d.m.Y') }}</td>
                            <td>{{ $course->lesson_time ? $entry['start']->format('H:i').' do '.$entry['end']->format('H:i') : 'do ustalenia' }}</td>
                            <td lang="{{ \App\Support\Languages::code($course->language) }}">{{ $entry['lesson']->title }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </article>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
