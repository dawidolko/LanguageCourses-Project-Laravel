@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => \App\Support\Seo::title('Autorzy zdjęć i licencje', ['źródła materiałów serwisu', 'źródła']),
    'metaDescription' => \App\Support\Seo::description(
        'Lista zdjęć użytych w languageCourses: miejsce, autor, licencja i strona źródłowa w Wikimedia Commons. Także kroje pisma i ikony.'
    ),
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Autorzy zdjęć i licencje']]])

        <div class="lc-section-head">
            <h1>Autorzy zdjęć i licencje</h1>
            <p>Fotografie pochodzą z Wikimedia Commons. Zostały wykadrowane i zmniejszone, poza tym nic w nich nie zmieniono.</p>
        </div>

        <ul class="lc-credits">
            @foreach ($photos as $key => $photo)
                <li>
                    <x-photo :name="$key" sizes="160px" silent />
                    <div>
                        <h2>{{ $photo['place'] }}</h2>
                        <p>Autor: {{ $photo['author'] }}</p>
                        <p><a href="{{ $photo['source'] }}" rel="noopener">Oryginał<span class="lc-visually-hidden">: {{ $photo['title'] }}</span></a>, @if ($photo['licence_url'])<a href="{{ $photo['licence_url'] }}" rel="license noopener">{{ $photo['licence'] }}</a>@else{{ $photo['licence'] }}@endif</p>
                    </div>
                </li>
            @endforeach
        </ul>

        <section class="lc-section lc-prose" aria-labelledby="other-heading">
            <h2 id="other-heading">Kroje pisma, ikony i flagi</h2>
            <p>Teksty składa Lexend, a nagłówki Literata, oba na licencji SIL Open Font License 1.1. Ikony to wybór z Bootstrap Icons na licencji MIT. Osiem flag pochodzi z Wikimedia Commons i jest w domenie publicznej. Listę plików i ich źródeł zawiera <a href="https://github.com/dawidolko/LanguageCourses-Project-Laravel/blob/main/CREDITS.md" rel="noopener">CREDITS.md</a>.</p>
        </section>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
