{{--
    Site footer (contentinfo landmark).

    The body is a flex column and the main region takes the free height, so the
    footer sits at the bottom of a short page without covering a long one.
--}}
<footer class="lc-footer" role="contentinfo">
    <div class="lc-shell">
        <div class="lc-footer-grid">
            <div>
                <h2>languageCourses</h2>
                <p>Kursy językowe online. Plan lekcji i lektora poznajesz przed zapisem, a datę rozpoczęcia wybierasz sam.</p>
                <p>Szkoła, lektorzy i zapisy są zmyślone. To projekt programistyczny Dawida Olko z otwartym kodem.</p>
            </div>

            <div>
                <h2>Kursy</h2>
                <ul>
                    <li><a href="{{ route('courses.index') }}">Wszystkie kursy</a></li>
                    <li><a href="{{ route('home') }}#starty">Najbliższe starty</a></li>
                    <li><a href="{{ route('placement.index') }}">Test poziomujący</a></li>
                    <li><a href="{{ route('levels') }}">Poziomy od A1 do C1</a></li>
                </ul>
            </div>

            <div>
                <h2>Szkoła</h2>
                <ul>
                    <li><a href="{{ route('teachers') }}">Lektorzy</a></li>
                    <li><a href="{{ route('phrases') }}">Rozmówki</a></li>
                    <li><a href="{{ route('home') }}#pytania">Pytania i odpowiedzi</a></li>
                    <li><a href="{{ route('regulamin') }}">Regulamin</a></li>
                </ul>
            </div>

            <div>
                <h2>Projekt</h2>
                <ul>
                    <li><a href="https://github.com/dawidolko/LanguageCourses-Project-Laravel" rel="noopener">Kod źródłowy na GitHubie</a></li>
                    <li><a href="{{ route('credits') }}">Autorzy zdjęć i licencje</a></li>
                    <li><a href="https://github.com/sponsors/dawidolko" rel="noopener">Wesprzyj przez GitHub Sponsors</a></li>
                    <li><a href="https://buycoffee.to/dawidolko" rel="noopener">Postaw kawę na buycoffee.to</a></li>
                </ul>
            </div>

            @unless (config('demo.enabled'))
                <div>
                    <h2>Kontakt</h2>
                    <ul>
                        <li>
                            <a href="mailto:languageCourses@contact.com">
                                <i class="bi bi-envelope" aria-hidden="true"></i>
                                languageCourses@contact.com
                            </a>
                        </li>
                    </ul>
                </div>
            @endunless

            @php
                /* Only profiles with an address set in the environment (config/social.php); no placeholder links. */
                $socialLinks = array_filter(config('social.links', []), fn ($link) => filled($link['url'] ?? null));
            @endphp
            @if (count($socialLinks) > 0)
                <div>
                    <h2>Social media</h2>
                    <div class="lc-social">
                        @foreach ($socialLinks as $link)
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi {{ $link['icon'] }}" aria-hidden="true"></i>
                                <span class="lc-visually-hidden">{{ $link['label'] }} (otwiera się w nowej karcie)</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="lc-footer-bottom">
            <p>Autor: <a href="https://dawidolko.pl" rel="noopener">Dawid Olko</a>. Kod na licencji MIT, zdjęcia na <a href="{{ route('credits') }}">licencjach autorów</a>.</p>
        </div>
    </div>
</footer>
