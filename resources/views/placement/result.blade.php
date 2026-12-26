@include('layouts.html')

@php
    $code = \App\Support\Languages::code($language);
    $level = \App\Support\Levels::ALL[$result['level']];
    $exact = $courses->first()?->level === $result['level'];
@endphp

@include('layouts.head', [
    'pageTitle' => 'Twój wynik: '.$result['level'].' - test poziomujący | languageCourses',
    'metaDescription' => 'Wynik testu poziomującego i kursy, od których warto zacząć.',
    'canonical' => route('placement.show', $slug),
    'robots' => 'noindex, follow',
])

<body>
@include('layouts.navbar')

<main id="main-content">
    <div class="lc-shell">
        @include('layouts.breadcrumbs', ['crumbs' => [
            ['label' => 'Test poziomujący', 'url' => route('placement.index')],
            ['label' => $language, 'url' => route('placement.show', $slug)],
            ['label' => 'Wynik'],
        ]])

        <div class="lc-result">
            <div>
                <h1>Zacznij od poziomu <span class="lc-marked">{{ $result['level'] }}</span></h1>
                <p class="lc-result-lead">Dobre odpowiedzi: {{ $result['right'] }} z {{ $result['total'] }}. {{ $result['level'] }} to poziom {{ $level['name'] }}.</p>
                <p>{{ $level['text'] }}</p>
                <p><a href="{{ route('placement.show', [$slug] + collect($answers)->mapWithKeys(fn ($value, $number) => ['p'.$number => $value])->all()) }}">Popraw odpowiedzi</a> albo <a href="{{ route('placement.show', $slug) }}">zacznij od nowa</a>.</p>
            </div>
            <table class="lc-scores">
                <caption>Dobre odpowiedzi na każdym poziomie</caption>
                <tbody>
                    @foreach ($result['scores'] as $name => $score)
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            <td class="lc-scores-dots" aria-hidden="true">@for ($i = 0; $i < $score['total']; $i++)<i @class(['is-on' => $i < $score['right']])></i>@endfor</td>
                            <td>{{ $score['right'] }} z {{ $score['total'] }}</td>
                            <td>{{ $score['passed'] ? 'opanowany' : 'do powtórki' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <section class="lc-section" aria-labelledby="suggested-heading">
            <div class="lc-section-head">
                <h2 id="suggested-heading">Kursy na początek</h2>
                @if ($courses->isNotEmpty() && ! $exact)
                    <p>Nie mamy teraz kursu na poziomie {{ $result['level'] }}. To najbliższe.</p>
                @endif
            </div>
            @if ($courses->isEmpty())
                <div class="lc-empty">
                    <h3>Nie ma teraz kursów z tego języka</h3>
                    <p>Zobacz pozostałe kursy w ofercie.</p>
                    <a class="btn custom-btn" href="{{ route('courses.index') }}">Wszystkie kursy</a>
                </div>
            @else
                <ul class="lc-courses">
                    @foreach ($courses as $course)
                        <x-course-row :course="$course" :brief="! $loop->first" />
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="lc-section" aria-labelledby="review-heading">
            <div class="lc-section-head"><h2 id="review-heading">Twoje odpowiedzi</h2></div>
            <ol class="lc-review">
                @foreach ($questions as $index => $question)
                    @php
                        $given = $answers[$index + 1] ?? null;
                        $right = $given === $question['right'];
                    @endphp
                    <li>
                        <p class="lc-review-sentence" lang="{{ $code }}">{!! str_replace('___', '<mark>'.e($question['answers'][$question['right']]).'</mark>', e($question['sentence'])) !!}</p>
                        <p @class(['lc-review-state', 'is-right' => $right])>
                            @if ($right)
                                <i class="bi bi-check-lg" aria-hidden="true"></i>Dobrze
                            @elseif ($given === null)
                                Bez odpowiedzi
                            @else
                                <i class="bi bi-x-lg" aria-hidden="true"></i>Twoja odpowiedź: <span lang="{{ $code }}">{{ $question['answers'][$given] }}</span>
                            @endif
                        </p>
                        <p class="lc-review-why">{{ $question['why'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</main>

@include('layouts.footer')
</body>
</html>
