@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Edycja zapisu ' . $enrollment->id . ' - panel administratora | languageCourses',
    'metaDescription' => 'Panel administratora: edycja statusu zapisu na kurs.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Zapisy', 'url' => route('admin.enrollment')],
            ['label' => 'Zapis ' . $enrollment->id],
        ]])

        <h1>Edytuj zapis {{ $enrollment->id }}</h1>

        @include('layouts.demo-readonly')
        @include('layouts.session-error')
        @include('layouts.validation-error')

        @php $course = $enrollment->course(); @endphp
        <div class="lc-columns">
        <section class="lc-form-card" aria-labelledby="enrollment-facts">
            <h2 id="enrollment-facts">Kto i na co</h2>
            <p class="lc-who">
                <x-avatar :user="$enrollment->user" />
                <span>{{ $enrollment->user->name ?? 'Konto usunięte' }}</span>
            </p>
            <dl class="lc-facts">
                <div>
                    <dt>Kurs</dt>
                    <dd>{{ $course->name ?? 'Kurs niedostępny' }}</dd>
                </div>
                <div>
                    <dt>Data rozpoczęcia</dt>
                    <dd>{{ $enrollment->lesson_date->format('d.m.Y') }}</dd>
                </div>
                <div>
                    <dt>Lekcje</dt>
                    <dd>{{ $enrollment->lessons->count() }}</dd>
                </div>
                <div>
                    <dt>Cena</dt>
                    <dd>{{ \App\Support\Polish::price($enrollment->price) }}</dd>
                </div>
            </dl>
        </section>

        <section class="lc-form-card" aria-labelledby="enrollment-status">
            <h2 id="enrollment-status">Status</h2>
            <form action="{{ route('admin.enrollments.update', $enrollment->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="lc-field">
                    <label for="status">Status zapisu</label>
                    <select name="status" id="status"
                            class="form-select @error('status') is-invalid @enderror"
                            aria-describedby="status-hint @error('status') status-error @enderror">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($enrollment->status === $status)>
                                {{ __('status_'.$status) }}
                            </option>
                        @endforeach
                    </select>
                    <span class="lc-hint" id="status-hint">Zmianę statusu widać od razu na liście kursów tej osoby.</span>
                    @error('status')
                        <span class="invalid-feedback" id="status-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="lc-row-actions">
                    <button type="submit" class="btn custom-btn">Zaktualizuj</button>
                    <a href="{{ route('admin.enrollment') }}" class="btn lc-btn-secondary">Anuluj</a>
                </div>
            </form>
        </section>
        </div>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
