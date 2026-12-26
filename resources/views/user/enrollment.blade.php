@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => $course->name.' - mój kurs | languageCourses',
    'metaDescription' => 'Plan lekcji, postęp i potwierdzenie zapisu na kurs.',
    'robots' => 'noindex, nofollow',
])

@php $next = collect($plan)->first(fn ($entry) => ! $entry['done'] && $entry['end']->gt(\App\Support\Timetable::now())); @endphp

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Moje kursy', 'url' => route('user.profile')], ['label' => $course->name]]])

        <h1>{{ $course->name }}</h1>

        @include('layouts.session-error')

        <div class="lc-course-layout lc-course-layout--plain">
            <div class="lc-sidebar">
                <section class="lc-sidecard" aria-labelledby="enrolment-heading">
                    <h2 id="enrolment-heading">Twój zapis</h2>
                    <x-progress :plan="$plan" />
                    <dl class="lc-facts">
                        <div><dt>Status</dt><dd>{{ __('status_'.$enrollment->status) }}</dd></div>
                        @if ($next)
                            <div><dt>Następna lekcja</dt><dd>{{ \App\Support\Polish::day($next['start']) }}@if ($course->lesson_time), {{ $next['start']->format('H:i') }}@endif</dd></div>
                        @endif
                        <div><dt>Ostatnia lekcja</dt><dd>{{ \App\Support\Polish::day(end($plan)['start'], true) }}</dd></div>
                        <div><dt>Prowadzi</dt><dd>{{ $course->teacher->name ?? 'lektor szkoły' }}</dd></div>
                        <div><dt>Cena</dt><dd>{{ \App\Support\Polish::price($enrollment->price) }}</dd></div>
                        <div><dt>Numer zapisu</dt><dd>{{ $enrollment->id }}</dd></div>
                    </dl>
                    <div class="lc-stack-buttons">
                        <a class="btn custom-btn" href="{{ route('user.enrollment.confirmation', $enrollment->id) }}"><i class="bi bi-printer" aria-hidden="true"></i>Potwierdzenie do wydruku</a>
                        <a class="btn lc-btn-secondary" href="{{ route('user.enrollment.calendar', $enrollment->id) }}"><i class="bi bi-calendar-event" aria-hidden="true"></i>Dodaj lekcje do kalendarza</a>
                        <a class="btn lc-btn-secondary" href="{{ route('courses.show', $course->id) }}">Strona kursu</a>
                    </div>
                    @if ($enrollment->canBeCancelled())
                        <form method="POST" action="{{ route('user.enrollment.cancel', $enrollment->id) }}" class="lc-cancel" onsubmit="return confirm('Wycofać zapis na ten kurs?')">
                            @csrf
                            @method('DELETE')
                            <p>Zapis czeka na zatwierdzenie. Do tego czasu możesz go wycofać.</p>
                            <button type="submit" class="btn btn-danger">Wycofaj zapis</button>
                        </form>
                    @endif
                </section>
            </div>

            <section aria-labelledby="plan-heading">
                <h2 id="plan-heading">Plan lekcji</h2>
                <ol class="lc-plan">
                    @foreach ($plan as $entry)
                        <li @class(['is-done' => $entry['done'], 'is-next' => $next && $entry['lesson']->is($next['lesson'])])>
                            <time class="lc-date" datetime="{{ $entry['start']->toIso8601String() }}">
                                <span class="lc-date-day">{{ $entry['start']->format('j') }}</span>
                                <span>{{ $entry['start']->locale('pl')->isoFormat('MMM') }}</span>
                            </time>
                            <div>
                                <h3 lang="{{ \App\Support\Languages::code($course->language) }}">{{ $entry['lesson']->title }}</h3>
                                <p>{{ $entry['lesson']->description }}</p>
                                <p class="lc-plan-when">
                                    {{ $entry['start']->locale('pl')->isoFormat('dddd') }}@if ($course->lesson_time), {{ $entry['start']->format('H:i') }} do {{ $entry['end']->format('H:i') }}@endif
                                    @if ($entry['done'])
                                        <span class="lc-plan-state"><i class="bi bi-check-lg" aria-hidden="true"></i>za tobą</span>
                                    @elseif ($next && $entry['lesson']->is($next['lesson']))
                                        <span class="lc-plan-state lc-marked">następna</span>
                                    @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
