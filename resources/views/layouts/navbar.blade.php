{{--
    Site header: skip link + banner landmark + primary navigation.

    The skip link lives here rather than in each view, so every page that
    includes the navbar gets a working "jump to content" affordance
    (WCAG 2.4.1). Its target is <main id="main-content"> in the views.
--}}
<a class="lc-skip-link" href="#main-content">Przejdź do treści głównej</a>

<header class="lc-header navbar navbar-expand-xl sticky-top" role="banner">
    <div class="container-fluid lc-header-inner">
        <a class="navbar-brand" href="{{ route('home') }}">
            <span class="lc-logo-tile" aria-hidden="true"><i class="bi bi-translate"></i></span>
            <b>language<wbr><span class="lc-brand-mark">Courses</span></b>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarScroll"
                aria-controls="navbarScroll" aria-expanded="false" aria-label="Rozwiń menu nawigacji">
            <span class="navbar-toggler-icon"></span>
        </button>

        <nav class="collapse navbar-collapse" id="navbarScroll" aria-label="Nawigacja główna">
            <ul class="navbar-nav me-auto my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}"
                       @if (request()->routeIs('home')) aria-current="page" @endif>Strona główna</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('courses.index') }}"
                       @if (request()->routeIs('courses.index')) aria-current="page" @endif>Kursy</a>
                </li>
                <li class="nav-item dropdown">
                    <button class="nav-link dropdown-toggle" type="button" id="coursesDropdown"
                            data-bs-toggle="dropdown" aria-expanded="false">Rodzaje</button>
                    <ul class="dropdown-menu" aria-labelledby="coursesDropdown">
                        @forelse ($navCourses as $course)
                            <li>
                                <a class="dropdown-item" href="{{ route('courses.show', ['id' => $course->id]) }}">{{ $course->name }}</a>
                            </li>
                        @empty
                            <li><span class="dropdown-item text-muted">Brak kursów</span></li>
                        @endforelse
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('regulamin') }}"
                       @if (request()->routeIs('regulamin')) aria-current="page" @endif>Regulamin</a>
                </li>
            </ul>

            @can('is-admin')
                <ul class="navbar-nav admin-nav ms-auto" aria-label="Nawigacja administratora">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.index') }}"
                           @if (request()->routeIs('admin.index')) aria-current="page" @endif>Panel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.enrollment') }}"
                           @if (request()->routeIs('admin.enrollment')) aria-current="page" @endif>Zapisy</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.users') }}"
                           @if (request()->routeIs('admin.users')) aria-current="page" @endif>Użytkownicy</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.courses') }}"
                           @if (request()->routeIs('admin.courses')) aria-current="page" @endif>Oferta</a>
                    </li>
                </ul>
            @endcan
        </nav>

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
                <li><a class="dropdown-item" href="{{ route('user.profile') }}"><i class="bi bi-person" aria-hidden="true"></i>Mój profil</a></li>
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
</header>

@include('layouts.demo-notice')
@include('layouts.success-toast')
