{{--
    Site header: skip link + banner landmark + primary navigation.

    The skip link lives here rather than in each view, so every page that
    includes the navbar gets a working "jump to content" affordance
    (WCAG 2.4.1). Its target is <main id="main-content"> in the views.
--}}
<a class="lc-skip-link" href="#main-content">Przejdź do treści głównej</a>

<header class="lc-header navbar navbar-expand-xl sticky-top" role="banner">
    <div class="container-fluid lc-header-inner">
        <a class="navbar-brand" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
            <span class="lc-logo-tile" aria-hidden="true"><i class="bi bi-translate"></i></span>
            <b>language<wbr><span class="lc-brand-mark">Courses</span></b>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarScroll"
                aria-controls="navbarScroll" aria-expanded="false" aria-label="Menu nawigacji">
            <span class="navbar-toggler-icon"></span>
        </button>

        <nav class="collapse navbar-collapse" id="navbarScroll" aria-label="Nawigacja główna">
            <ul class="navbar-nav me-auto my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('courses.index') }}"
                       @if (request()->routeIs('courses.index')) aria-current="page" @endif>Kursy</a>
                </li>
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle" type="button" id="languagesDropdown"
                            data-bs-toggle="dropdown" aria-expanded="false">Języki</button>
                    <ul class="dropdown-menu lc-menu-languages" aria-labelledby="languagesDropdown">
                        @forelse ($navLanguages as $language => $total)
                            <li>
                                <a class="dropdown-item" href="{{ route('courses.index', ['language' => $language]) }}">
                                    <x-flag :language="$language" />{{ $language }}
                                    <span class="lc-menu-count">{{ $total }}<span class="lc-visually-hidden"> {{ \App\Support\Polish::plural($total, 'kurs', 'kursy', 'kursów') }}</span></span>
                                </a>
                            </li>
                        @empty
                            <li><span class="dropdown-item text-muted">Brak kursów</span></li>
                        @endforelse
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('placement.index') }}"
                       @if (request()->routeIs('placement.*')) aria-current="page" @endif>Test poziomujący</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('phrases') }}"
                       @if (request()->routeIs('phrases')) aria-current="page" @endif>Rozmówki</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('teachers') }}"
                       @if (request()->routeIs('teachers')) aria-current="page" @endif>Lektorzy</a>
                </li>
                @can('is-admin')
                    <li class="nav-item dropdown admin-nav">
                        <button class="nav-link dropdown-toggle" type="button" id="adminDropdown"
                                data-bs-toggle="dropdown" aria-expanded="false">Administracja</button>
                        <ul class="dropdown-menu" aria-labelledby="adminDropdown">
                            @foreach (['admin.index' => 'Panel', 'admin.enrollment' => 'Zapisy', 'admin.courses' => 'Kursy', 'admin.teachers' => 'Lektorzy', 'admin.users' => 'Użytkownicy'] as $name => $label)
                                <li><a class="dropdown-item" href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endcan
            </ul>
        </nav>

        <div class="lc-header-tools">
            <x-theme-switch />

            @auth
                <a class="lc-icon-button" href="{{ route('user.cart') }}" @if (request()->routeIs('user.cart')) aria-current="page" @endif>
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span class="lc-visually-hidden">Koszyk, {{ \App\Support\Polish::count($cartCount, 'kurs', 'kursy', 'kursów') }}</span>
                    @if ($cartCount > 0)
                        <span class="lc-badge" aria-hidden="true">{{ $cartCount }}</span>
                    @endif
                </a>
            @endauth

            @guest
                <a class="lc-user-menu lc-user-menu--guest" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>{{ __('account_sign_in') }}
                </a>
            @endguest

            @auth
            <div class="dropdown" id="navbar-user">
                <button class="lc-user-menu dropdown-toggle" type="button" id="navbarDropdownMenuAvatar"
                        data-bs-toggle="dropdown" aria-expanded="false">
                    <x-avatar :user="Auth::user()" />
                    <span class="lc-user-name">{{ Auth::user()->name }}</span>
                    <span class="lc-visually-hidden">, {{ __('account_menu') }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdownMenuAvatar">
                    <li><a class="dropdown-item" href="{{ route('user.profile') }}"><i class="bi bi-person" aria-hidden="true"></i>Moje kursy</a></li>
                    <li><a class="dropdown-item" href="{{ route('user.cart') }}"><i class="bi bi-bag" aria-hidden="true"></i>Koszyk</a></li>
                    <li><a class="dropdown-item" href="{{ route('user.settings') }}"><i class="bi bi-gear" aria-hidden="true"></i>Ustawienia</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('account_sign_out') }}</button>
                        </form>
                    </li>
                </ul>
            </div>
            @endauth
        </div>
    </div>
</header>

@include('layouts.demo-notice')
@include('layouts.success-toast')
