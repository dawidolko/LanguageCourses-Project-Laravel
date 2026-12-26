@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Moje kursy - languageCourses',
    'metaDescription' => 'Twoje kursy w languageCourses: najbliższe lekcje, postęp i potwierdzenia zapisów.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Moje kursy']]])

        <div class="lc-panel-head">
            <x-avatar :user="$user" size="lg" />
            <div>
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }}</p>
            </div>
            <div class="lc-row-actions">
                <a href="{{ route('courses.index') }}" class="btn custom-btn">Dodaj kurs</a>
                <a href="{{ route('user.settings') }}" class="btn lc-btn-secondary">Ustawienia konta</a>
            </div>
        </div>

        @include('layouts.session-error')
        @include('layouts.validation-error')

        @if ($enrollments->isEmpty())
            <div class="lc-empty">
                <h2>Nie masz jeszcze żadnego kursu</h2>
                <p>Po zapisie zobaczysz tu plan lekcji, postęp i potwierdzenie do wydruku.</p>
                <a href="{{ route('courses.index') }}" class="btn custom-btn">Wybierz kurs</a>
            </div>
        @else
            <div class="lc-panel">
                <section aria-labelledby="enrollments-heading">
                    <h2 id="enrollments-heading">Kursy</h2>
                    <ul class="lc-courses lc-courses--panel">
                        @foreach ($enrollments as $enrollment)
                            @php $course = $enrollment->course(); @endphp
                            <li class="lc-course">
                                @if ($course)
                                    <x-course-picture :course="$course" class="lc-course-photo" sizes="(min-width: 768px) 176px, 128px" />
                                    <div class="lc-course-main">
                                        <h3 class="lc-course-title"><a href="{{ route('user.enrollment', $enrollment->id) }}">{{ $course->name }}</a></h3>
                                        <p class="lc-course-facts">
                                            <span><span class="lc-status lc-status--{{ $enrollment->status }}">{{ __('status_'.$enrollment->status) }}</span></span>
                                            <span>Od <time datetime="{{ $enrollment->lesson_date->toDateString() }}">{{ $enrollment->lesson_date->format('d.m.Y') }}</time></span>
                                            <span>Prowadzi {{ $course->teacher->name ?? 'lektor szkoły' }}</span>
                                        </p>
                                        <x-progress :plan="$plans[$enrollment->id]" />
                                    </div>
                                @else
                                    <div class="lc-course-main">
                                        <h3 class="lc-course-title">Zapis {{ $enrollment->id }}</h3>
                                        <p>Tego kursu nie ma już w ofercie.</p>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($enrollments->hasPages())
                        <nav aria-label="Strony listy zapisów">{{ $enrollments->onEachSide(1)->links('vendor.pagination.accessible') }}</nav>
                    @endif
                </section>

                <section class="lc-agenda" aria-labelledby="agenda-heading">
                    <h2 id="agenda-heading">Najbliższe lekcje</h2>
                    @if ($upcoming->isEmpty())
                        <p>Nie masz zaplanowanych lekcji.</p>
                    @else
                        <ol>
                            @foreach ($upcoming as $entry)
                                @php $course = $entry['enrollment']->course(); @endphp
                                <li>
                                    <time class="lc-date" datetime="{{ $entry['start']->toIso8601String() }}">
                                        <span class="lc-date-day">{{ $entry['start']->format('j') }}</span>
                                        <span>{{ $entry['start']->locale('pl')->isoFormat('MMM') }}</span>
                                    </time>
                                    <div>
                                        <h3 lang="{{ \App\Support\Languages::code($course->language) }}">{{ $entry['lesson']->title }}</h3>
                                        <p>{{ $course->name }}</p>
                                        <p>{{ $entry['start']->locale('pl')->isoFormat('dddd') }}@if ($course->lesson_time), {{ $entry['start']->format('H:i') }} do {{ $entry['end']->format('H:i') }}@endif{{ $entry['enrollment']->status === 'pending' ? ', po zatwierdzeniu' : '' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>
        @endif
    </div>
</main>

@include('layouts.footer')
</body>
</html>
