@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Zapisy - panel administratora | languageCourses',
    'metaDescription' => 'Panel administratora: lista zapisów na kursy.',
    'robots' => 'noindex, nofollow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Panel administratora', 'url' => route('admin.index')], ['label' => 'Zapisy']]])

        <h1>Zapisy na kursy</h1>

        @include('layouts.demo-readonly')
        @include('layouts.session-error')
        @include('layouts.validation-error')

        <nav class="lc-tabs" aria-label="Status zapisów">
            <a href="{{ route('admin.enrollment') }}" @if (! $status) aria-current="page" @endif>Wszystkie ({{ $counts->sum() }})</a>
            @foreach (\App\Models\Enrollment::STATUSES as $option)
                <a href="{{ route('admin.enrollment', ['status' => $option]) }}" @if ($status === $option) aria-current="page" @endif>{{ __('status_'.$option) }} ({{ $counts[$option] ?? 0 }})</a>
            @endforeach
        </nav>

        @if ($enrollments->isEmpty())
            <div class="lc-empty">
                <h2>Nie ma takich zapisów</h2>
                <p>{{ $status ? 'Wybierz inny status powyżej.' : 'Nikt nie zapisał się jeszcze na żaden kurs.' }}</p>
            </div>
        @else
            @include('admin.enrollments-table', ['caption' => 'Zapisy od najnowszego, z datą rozpoczęcia i statusem.', 'actions' => true])

            @if ($enrollments->hasPages())
                <nav aria-label="Paginacja listy zapisów">
                    {{ $enrollments->onEachSide(1)->appends(array_filter(['status' => $status]))->links('vendor.pagination.accessible') }}
                </nav>
            @endif
        @endif
    </div>
</main>

@include('layouts.footer')
</body>
</html>
