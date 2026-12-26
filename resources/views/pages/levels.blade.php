@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Poziomy językowe od A1 do C1', ['co oznaczają', 'opis']),
    'metaDescription' => \App\Support\Seo::description(
        'Co oznaczają poziomy A1, A2, B1, B2 i C1. Krótki opis, trzy umiejętności na każdym poziomie i kursy, które na nim prowadzimy.',
        '',
        ['Znajdź swój poziom i kurs.']
    ),
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Poziomy']]])

        <div class="lc-section-head">
            <h1>Poziomy od A1 do C1</h1>
            <p>Skala Rady Europy mówi, co umiesz zrobić w języku, a nie ile reguł znasz. Przeczytaj opisy i zatrzymaj się na pierwszym, który jeszcze nie pasuje. To twój poziom kursu.</p>
        </div>

        @foreach ($levels as $code => $level)
            <section class="lc-level" id="poziom-{{ $code }}" aria-labelledby="level-{{ $code }}">
                <h2 id="level-{{ $code }}"><span class="lc-level-code">{{ $code }}</span> {{ $level['name'] }}</h2>
                <div class="lc-level-text">
                    <p>{{ $level['text'] }}</p>
                    <ul class="lc-ticks">
                        @foreach ($level['signs'] as $sign)
                            <li>{{ $sign }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="lc-level-courses">
                    <h3>Kursy na tym poziomie</h3>
                    @if ($courses->has($code))
                        <ul>
                            @foreach ($courses[$code]->take(5) as $course)
                                <li><a href="{{ route('courses.show', $course->id) }}"><x-flag :language="$course->language" />{{ $course->name }}</a></li>
                            @endforeach
                        </ul>
                        @if ($courses[$code]->count() > 5)
                            <a class="lc-level-more" href="{{ route('courses.index', ['level' => $code]) }}">Wszystkie na poziomie {{ $code }} ({{ $courses[$code]->count() }})</a>
                        @endif
                    @else
                        <p>Teraz nie prowadzimy kursu na tym poziomie.</p>
                    @endif
                </div>
            </section>
        @endforeach

        <p class="lc-after">Pełny opis skali publikuje <a href="https://www.coe.int/en/web/common-european-framework-reference-languages" rel="noopener">Rada Europy</a>. Nie masz pewności? <a href="{{ route('placement.index') }}">Zrób test poziomujący</a>.</p>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
