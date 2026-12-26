@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Lektorzy - panel administratora | languageCourses',
    'metaDescription' => 'Panel administratora: lektorzy i ich opisy.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Panel administratora', 'url' => route('admin.index')], ['label' => 'Lektorzy']]])

        <h1>Lektorzy</h1>

        @include('layouts.demo-readonly')
        @include('layouts.session-error')
        @include('layouts.validation-error')

        @foreach ($teachers as $teacher)
            <details class="lc-edit-lesson">
                <summary><x-initials :name="$teacher->name" /> {{ $teacher->name }} <span class="lc-hint">{{ \App\Support\Polish::count($teacher->courses_count, 'kurs', 'kursy', 'kursów') }}</span></summary>
                <form action="{{ route('admin.updateTeacher', $teacher->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="lc-form-grid">
                        <x-field name="name" :id="'name-'.$teacher->id" label="Imię i nazwisko" :value="$teacher->name" required />
                        <x-field name="email" :id="'email-'.$teacher->id" label="E-mail" type="email" :value="$teacher->email" required />
                        <x-field name="phone" :id="'phone-'.$teacher->id" label="Telefon" type="tel" :value="$teacher->phone" :max="15" required />
                        <x-field name="bio" :id="'bio-'.$teacher->id" label="Kilka słów o sposobie pracy" :value="$teacher->bio" :max="1000" rows="3" class="lc-span-2" />
                    </div>
                    <button type="submit" class="btn custom-btn">Zapisz dane</button>
                </form>
            </details>
        @endforeach

        @if ($teachers->hasPages())
            <nav aria-label="Strony listy lektorów">{{ $teachers->onEachSide(1)->links('vendor.pagination.accessible') }}</nav>
        @endif

        <form class="lc-form-card lc-add-lesson" action="{{ route('admin.addTeacher') }}" method="POST">
            @csrf
            <fieldset>
                <legend>Dodaj lektora</legend>
                <div class="lc-form-grid">
                    <x-field name="name" label="Imię i nazwisko" :value="old('name')" required />
                    <x-field name="email" label="E-mail" type="email" :value="old('email')" required />
                    <x-field name="phone" label="Telefon" type="tel" :value="old('phone')" :max="15" required />
                    <x-field name="bio" label="Kilka słów o sposobie pracy" :value="old('bio')" :max="1000" rows="3" class="lc-span-2" />
                </div>
            </fieldset>
            <button type="submit" class="btn custom-btn">Dodaj lektora</button>
        </form>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
