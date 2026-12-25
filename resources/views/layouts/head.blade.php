{{--
    Shared document head.

    Every view includes this with a $pageTitle, which stays the canonical way to
    set the title. On top of that each view may now define optional variables to
    control its own SEO metadata without touching a controller:

      $pageTitle        - required, the <title>
      $metaDescription  - unique description for this page
      $metaImage        - absolute or relative URL of the social sharing image
      $metaImageAlt     - what the social image shows, for a page with its own image
      $canonical        - override the canonical URL (defaults to current URL)
      $robots           - e.g. 'noindex, nofollow' for private pages
      $jsonLd           - an array (or array of arrays) rendered as JSON-LD
--}}
@php
    $siteName = 'languageCourses';
    $metaTitle = $pageTitle ?? $siteName;
    $metaDescription = $metaDescription
        ?? 'Kursy językowe online w languageCourses: plan lekcji i lektor znani przed zapisem, a datę rozpoczęcia wybierasz sam. Zapisz się online.';
    $metaImageUrl = isset($metaImage) ? url($metaImage) : asset('og-image.jpg');
    $metaImageUrlAlt = $metaImageAlt ?? (isset($metaImage) ? $metaTitle : 'Strona główna languageCourses: hasło „Naucz się języka, którego naprawdę użyjesz” obok kartek z powitaniami w trzech językach');
    $canonicalUrl = $canonical ?? url()->current();
    $metaRobots = config('demo.enabled') && ! config('demo.index') ? 'noindex, nofollow' : ($robots ?? 'index, follow');
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Primary SEO --}}
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    {{-- The site has a light and a dark theme that follow the system setting. --}}
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#FAFBFF" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#11142A" media="(prefers-color-scheme: dark)">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $metaImageUrl }}">
    @empty($metaImage)
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endempty
    <meta property="og:image:alt" content="{{ $metaImageUrlAlt }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $metaImageUrl }}">
    <meta name="twitter:image:alt" content="{{ $metaImageUrlAlt }}">

    {{-- A 64 px copy of the logo: the original is 1024 px and about 700 kB,
         which every page downloaded just for the tab icon. --}}
    <link rel="icon" href="{{ asset('storage/img/logo-64.png') }}" type="image/png" sizes="64x64">

    {{-- Fonts are self-hosted (public/fonts, declared in coursesStyle.css).
         Preload only the latin subsets of the two faces in the first view:
         Lexend for the interface text, Literata for the page title. --}}
    <link rel="preload" href="{{ asset('fonts/lexend-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/literata-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/coursesStyle.css') }}">

    <script defer src="{{ \App\Support\Assets::url('js/bootstrap.bundle.min.js') }}"></script>

    {{-- Structured data. Views pass a single schema array or a list of them.

         Seo::jsonLd sets JSON_HEX_TAG and its siblings: the payload is printed
         unescaped, and admin-editable content (course names, descriptions)
         flows into it, so a literal "</script>" must not be able to close the
         tag. tests/Feature/SeoTest.php holds that line. --}}
    @isset($jsonLd)
        @foreach ((array_is_list($jsonLd) ? $jsonLd : [$jsonLd]) as $schema)
            <script type="application/ld+json">{!! \App\Support\Seo::jsonLd($schema) !!}</script>
        @endforeach
    @endisset
    <script src="{{ \App\Support\Assets::url('a11y/a11y-panel.js') }}" data-accent="#2f3fbf" defer></script>
</head>
