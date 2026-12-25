{{--
    One error page for every code (errors/*.blade.php).

    Expects: $code, $heading, $text. The number is decoration next to the
    heading, so it is not announced twice.
--}}
@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => $code . ' - ' . $heading . ' | languageCourses',
    'metaDescription' => $text,
    'robots' => 'noindex, follow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        <div class="lc-error">
            <div class="lc-error-inner">
                <p class="lc-error-code" aria-hidden="true">{{ $code }}</p>
                <h1>{{ $heading }}</h1>
                <p>{{ $text }}</p>

                <div class="lc-error-actions">
                    <a href="{{ route('courses.index') }}" class="btn custom-btn">Przeglądaj kursy</a>
                    <a href="{{ route('home') }}" class="btn lc-btn-secondary">Strona główna</a>
                </div>

                {{-- The message helps while developing and must never show in production. --}}
                @if (App::environment('local') && isset($exception) && $exception->getMessage())
                    <details class="lc-error-detail">
                        <summary>Szczegóły techniczne (tylko środowisko lokalne)</summary>
                        <pre>{{ $exception->getMessage() }}</pre>
                    </details>
                @endif
            </div>
        </div>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
