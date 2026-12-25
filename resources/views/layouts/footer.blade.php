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
            </div>

            <div>
                <h2>Serwis</h2>
                <ul>
                    <li><a href="{{ route('home') }}">Strona główna</a></li>
                    <li><a href="{{ route('courses.index') }}">Wszystkie kursy</a></li>
                    <li><a href="{{ route('regulamin') }}">Regulamin</a></li>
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
            <p>&copy; {{ date('Y') }} languageCourses. Wszelkie prawa zastrzeżone.</p>
            <p><a href="{{ route('regulamin') }}">Regulamin serwisu</a></p>
        </div>
    </div>
</footer>

<script>
    // Show any server-rendered toasts once Bootstrap's bundle has parsed.
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof bootstrap === 'undefined') {
            return;
        }
        document.querySelectorAll('.toast').forEach(function (toastEl) {
            new bootstrap.Toast(toastEl).show();
        });
    });
</script>
