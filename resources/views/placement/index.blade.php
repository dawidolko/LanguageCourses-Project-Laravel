@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Test poziomujący z języka', ['angielski, niemiecki, hiszpański', 'online']),
    'metaDescription' => \App\Support\Seo::description(
        'Krótki test poziomujący z angielskiego, niemieckiego i hiszpańskiego. Dwanaście pytań, poziom od A1 do C1 i kursy, od których warto zacząć.',
        '',
        ['Sprawdź się bez zakładania konta.']
    ),
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Test poziomujący']]])

        <div class="lc-section-head">
            <h1>Test poziomujący</h1>
            <p>Dwanaście pytań, po trzy na każdy poziom od A1 do B2. Gdy nie wiesz, zostaw pytanie bez odpowiedzi, wtedy wynik będzie trafniejszy.</p>
        </div>

        <ul class="lc-tests">
            @foreach ($tests as $slug => $language)
                @php $sample = \App\Support\PlacementTest::questions($slug)[6]; @endphp
                <li>
                    <x-flag :language="$language" />
                    <div>
                        <h2><a href="{{ route('placement.show', $slug) }}">{{ $language }}</a></h2>
                        <p lang="{{ \App\Support\Languages::code($language) }}">{{ str_replace('___', '…', $sample['sentence']) }}</p>
                    </div>
                    <span class="btn lc-btn-secondary" aria-hidden="true">Zacznij test</span>
                </li>
            @endforeach
        </ul>

        <section class="lc-section lc-split" aria-labelledby="how-heading">
            <div class="lc-section-head"><h2 id="how-heading">Jak liczymy wynik</h2></div>
            <div class="lc-prose">
                <p>Poziom uznajemy za opanowany, gdy odpowiesz dobrze na dwa z trzech jego pytań. Polecany kurs zaczyna się na pierwszym poziomie, który jeszcze sprawia kłopot. Jeśli zaliczysz wszystkie, polecimy C1.</p>
                <p>To wskazówka, a nie egzamin. Test sprawdza gramatykę i słownictwo, nie mówienie. Odpowiedzi są tylko w adresie strony z wynikiem, niczego nie zapisujemy.</p>
                <p>Uczysz się innego języka? <a href="{{ route('levels') }}">Opis poziomów</a> pomoże ci wybrać kurs.</p>
            </div>
        </section>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
