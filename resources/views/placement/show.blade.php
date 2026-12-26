@include('layouts.html')

@php $code = \App\Support\Languages::code($language); @endphp

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Test poziomujący: '.mb_strtolower($language), ['sprawdź swój poziom', '12 pytań']),
    'metaDescription' => \App\Support\Seo::description(
        'Test poziomujący, '.mb_strtolower($language).': dwanaście pytań od A1 do B2 z wyjaśnieniem każdej odpowiedzi i listą pasujących kursów.',
        'Bez zakładania konta.'
    ),
    'canonical' => route('placement.show', $slug),
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Test poziomujący', 'url' => route('placement.index')], ['label' => $language]]])

        <div class="lc-split">
            <div class="lc-section-head lc-split-side">
                <h1>Test poziomujący: {{ mb_strtolower($language) }}</h1>
                <p>Wybierz słowo, które pasuje w miejsce wielokropka. Nie musisz odpowiadać na wszystko.</p>
            </div>

            <div>
                @include('layouts.session-error')

                <form class="lc-test" action="{{ route('placement.result', $slug) }}" method="GET">
                    <ol class="lc-questions">
                        @foreach ($questions as $index => $question)
                            @php $number = $index + 1; @endphp
                            <li class="lc-question">
                                <fieldset>
                                    <legend lang="{{ $code }}">{{ str_replace('___', '…', $question['sentence']) }}</legend>
                                    <div class="lc-answers">
                                        @foreach ($question['answers'] as $value => $answer)
                                            <label class="lc-answer">
                                                <input type="radio" name="p{{ $number }}" value="{{ $value }}" @checked(($answers[$number] ?? null) === $value)>
                                                <span lang="{{ $code }}">{{ $answer }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </li>
                        @endforeach
                    </ol>
                    <div class="lc-test-end">
                        <button type="submit" class="btn custom-btn">Pokaż mój poziom</button>
                        <p class="lc-hint">Wynik zobaczysz od razu. Niczego nie zapisujemy.</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
