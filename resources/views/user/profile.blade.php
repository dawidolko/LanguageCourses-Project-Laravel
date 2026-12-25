@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Twój profil - languageCourses',
    'metaDescription' => 'Podgląd Twojego konta w languageCourses: dane, awatar i lista kursów, na które jesteś zapisany.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Mój profil']]])

        {{-- One <h1> per page: the page title. The user's name is a heading
             inside the profile card, one level down. --}}
        <h1>Twój profil</h1>

        @include('layouts.session-error')
        @include('layouts.validation-error')

        @if (Auth::check())
            <section class="lc-profile-head" aria-labelledby="profile-identity">
                <x-avatar :user="$user" size="lg" />

                <div>
                    <h2 id="profile-identity">{{ $user->name }}</h2>
                    <ul class="lc-meta-list">
                        <li><strong>Email:</strong> {{ $user->email }}</li>
                        @if ($user->address)
                            <li><strong>Adres:</strong> {{ $user->address }}</li>
                        @endif
                    </ul>

                    <div class="lc-profile-actions">
                        <a href="{{ route('user.settings') }}" class="btn custom-btn">Edytuj dane</a>
                        <a href="{{ route('user.cart') }}" class="btn lc-btn-secondary">Koszyk</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn lc-btn-secondary">{{ __('account_sign_out') }}</button>
                        </form>
                    </div>
                </div>
            </section>

            <section aria-labelledby="enrollments-heading">
                <h2 id="enrollments-heading">Zapisane kursy</h2>

                @if ($enrollments->isEmpty())
                    <div class="lc-empty">
                        <h3>Nie masz jeszcze żadnych kursów</h3>
                        <p>Kiedy zapiszesz się na kurs, pojawi się on na tej liście wraz z terminem zajęć.</p>
                        <a href="{{ route('courses.index') }}" class="btn custom-btn">Przeglądaj kursy</a>
                    </div>
                @else
                    <div class="table-responsive lc-table-stack">
                        <table class="table">
                            <caption>Twoje zapisy z datą rozpoczęcia i statusem.</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Kurs</th>
                                    <th scope="col">Prowadzi</th>
                                    <th scope="col">Data zajęć</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($enrollments as $enrollment)
                                    @php
                                        // An enrolment always has at least one lesson, but guard
                                        // anyway so a data gap cannot 500 the profile page.
                                        $course = optional($enrollment->lessons->first())->course;
                                        $lessonDate = $enrollment->lesson_date
                                            ? \Carbon\Carbon::parse($enrollment->lesson_date)
                                            : null;
                                    @endphp
                                    <tr>
                                        <th scope="row" class="lc-row-title">
                                            <span class="lc-who">
                                                @if ($course)
                                                    <img class="lc-flag" src="{{ asset('storage/img/' . $course->path) }}" alt="" width="96" height="64" loading="lazy">
                                                    <a href="{{ route('courses.show', $course->id) }}">{{ $course->name }}</a>
                                                @else
                                                    <span>Kurs niedostępny</span>
                                                @endif
                                            </span>
                                        </th>
                                        <td data-label="Prowadzi">{{ $course->teacher->name ?? 'Brak danych' }}</td>
                                        <td data-label="Data zajęć">
                                            @if ($lessonDate)
                                                <time datetime="{{ $lessonDate->toDateString() }}">
                                                    {{ $lessonDate->format('d.m.Y') }}
                                                </time>
                                            @else
                                                Brak terminu
                                            @endif
                                        </td>
                                        <td data-label="Status"><span class="lc-status">{{ __('status_'.$enrollment->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @else
            <div class="lc-empty">
                <h2>Nie jesteś zalogowany</h2>
                <p>Zaloguj się, aby uzyskać dostęp do swojego profilu i zapisanych kursów.</p>
                <a href="{{ route('login') }}" class="btn custom-btn">Zaloguj się</a>
            </div>
        @endif
    </div>
</main>

@include('layouts.footer')
</body>
</html>
