{{--
    One course in the administration panel: a new one (without an id) or an old
    one with its programme below the form.
--}}
@include('layouts.html')

@php
    $isNew = ! $course->exists;
    $title = $isNew ? 'Nowy kurs' : $course->name;
    $days = array_map('intval', (array) old('days', $course->lessonDays()));
    $phrases = collect($course->phrases ?? [])->map(fn ($phrase) => implode(' | ', array_filter($phrase, fn ($part) => $part !== null)))->implode("\n");
@endphp

@include('layouts.head', [
    'pageTitle' => $title . ' - panel administratora | languageCourses',
    'metaDescription' => 'Panel administratora: dane kursu i jego program.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Panel administratora', 'url' => route('admin.index')],
            ['label' => 'Kursy', 'url' => route('admin.courses')],
            ['label' => $title],
        ]])

        <div class="lc-admin-head">
            <h1>{{ $title }}</h1>
            @unless ($isNew)
                <a class="btn lc-btn-secondary" href="{{ route('courses.show', $course->id) }}">Zobacz stronę kursu</a>
            @endunless
        </div>

        @include('layouts.demo-readonly')
        @include('layouts.session-error')
        @include('layouts.validation-error')

        <form class="lc-form-card" method="POST" enctype="multipart/form-data"
              action="{{ $isNew ? route('admin.addCourse') : route('admin.updateCourse', $course->id) }}">
            @csrf
            @unless ($isNew) @method('PUT') @endunless
            <input type="hidden" name="days" value="">

            <fieldset>
                <legend>Podstawy</legend>
                <div class="lc-form-grid">
                    <x-field name="name" label="Nazwa kursu" :value="old('name', $course->name)" required class="lc-span-2" />
                    <x-field name="language" label="Język" :value="old('language', $course->language)" :max="100" required hint="Po polsku, na przykład: Hiszpański." />
                    <x-field name="level" label="Poziom">
                        <select class="form-select" id="level" name="level">
                            <option value="">Nie podano</option>
                            @foreach (\App\Support\Levels::ALL as $code => $level)
                                <option value="{{ $code }}" @selected(old('level', $course->level) === $code)>{{ $code }} {{ $level['name'] }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="teacher_id" label="Lektor">
                        <select class="form-select" id="teacher_id" name="teacher_id" required>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $course->teacher_id) === $teacher->id)>{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="price" label="Cena w złotych" type="number" :value="old('price', $course->price)" :max="100000" required hint="0 oznacza kurs bezpłatny." />
                    <x-field name="description" label="Opis" :value="old('description', $course->description)" :max="5000" rows="3" required class="lc-span-2" />
                </div>
            </fieldset>

            <fieldset>
                <legend>Kiedy są lekcje</legend>
                <div class="lc-form-grid">
                    <div class="lc-field lc-span-2" role="group" aria-labelledby="days-label">
                        <span class="lc-label" id="days-label">Dni tygodnia</span>
                        <div class="lc-days">
                            @foreach (['pon.', 'wt.', 'śr.', 'czw.', 'pt.', 'sob.', 'niedz.'] as $index => $day)
                                <label class="lc-answer"><input type="checkbox" name="days[]" value="{{ $index + 1 }}" @checked(in_array($index + 1, $days, true))><span>{{ $day }}</span></label>
                            @endforeach
                        </div>
                    </div>
                    <x-field name="lesson_time" label="Godzina" type="time" :value="old('lesson_time', $course->lesson_time)" />
                </div>
            </fieldset>

            <fieldset>
                <legend>Treść strony kursu</legend>
                <div class="lc-form-grid">
                    <x-field name="placement_hint" label="Dla kogo jest ten kurs" :value="old('placement_hint', $course->placement_hint)" :max="500" rows="2" class="lc-span-2" />
                    <x-field name="outcomes" label="Co umie uczestnik po kursie" :value="old('outcomes', implode(PHP_EOL, $course->outcomes ?? []))" :max="2000" rows="5" hint="Każda umiejętność w osobnej linii." />
                    <x-field name="phrases" label="Zwroty" :value="old('phrases', $phrases)" :max="4000" rows="5" hint="Każdy w osobnej linii: zwrot | odczyt | tłumaczenie. Odczyt można pominąć." />
                    <x-field name="image" label="Zdjęcie" :hint="$isNew ? 'JPG, PNG albo WEBP, do 2 MB.' : 'Zostaw puste, aby zachować obecne. JPG, PNG albo WEBP, do 2 MB.'" class="lc-span-2">
                        <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="image-hint" @required($isNew)>
                    </x-field>
                </div>
            </fieldset>

            <div class="lc-row-actions">
                <button type="submit" class="btn custom-btn">{{ $isNew ? 'Dodaj kurs' : 'Zapisz kurs' }}</button>
                <a class="btn lc-btn-secondary" href="{{ route('admin.courses') }}">Wróć do listy</a>
            </div>
        </form>

        @unless ($isNew)
            <section class="lc-section" id="program" aria-labelledby="programme-heading">
                <div class="lc-section-head">
                    <h2 id="programme-heading">Program</h2>
                    <p>{{ \App\Support\Polish::lessons($course->lessons->count()) }}, razem {{ \App\Support\Polish::hours($course->minutes()) }}. Lekcje idą w kolejności dodania.</p>
                </div>

                @foreach ($course->lessons as $lesson)
                    <details class="lc-edit-lesson">
                        <summary><span class="lc-edit-number">{{ $loop->iteration }}.</span> {{ $lesson->title }} <span class="lc-hint">{{ $lesson->minutes }} minut</span></summary>
                        <form action="{{ route('admin.updateLesson', $lesson->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="lc-form-grid">
                                <x-field name="title" :id="'title-'.$lesson->id" label="Temat" :value="$lesson->title" required />
                                <x-field name="minutes" :id="'minutes-'.$lesson->id" label="Długość w minutach" type="number" :value="$lesson->minutes" :max="300" required />
                                <x-field name="description" :id="'description-'.$lesson->id" label="Opis" :value="$lesson->description" :max="2000" rows="2" required class="lc-span-2" />
                            </div>
                            <button type="submit" class="btn custom-btn">Zapisz lekcję</button>
                        </form>
                        <form action="{{ route('admin.deleteLesson', $lesson->id) }}" method="POST" onsubmit="return confirm('Usunąć tę lekcję?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Usuń lekcję</button>
                        </form>
                    </details>
                @endforeach

                <form class="lc-form-card lc-add-lesson" action="{{ route('admin.addLesson') }}" method="POST">
                    @csrf
                    <input type="hidden" name="course_id" value="{{ $course->id }}">
                    <fieldset>
                        <legend>Dodaj lekcję</legend>
                        <div class="lc-form-grid">
                            <x-field name="title" id="new-title" label="Temat" required />
                            <x-field name="minutes" id="new-minutes" label="Długość w minutach" type="number" :value="$course->lessons->last()->minutes ?? 90" :max="300" required />
                            <x-field name="description" id="new-description" label="Opis" :max="2000" rows="2" required class="lc-span-2" />
                        </div>
                    </fieldset>
                    <button type="submit" class="btn custom-btn">Dodaj lekcję</button>
                </form>
            </section>
        @endunless
    </div>
</main>

@include('layouts.footer')
</body>
</html>
