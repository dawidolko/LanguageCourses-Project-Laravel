@include('layouts.html')

@include('layouts.head', [
    'pageTitle' => 'Twój koszyk - languageCourses',
    'metaDescription' => 'Przejrzyj kursy dodane do koszyka, ustal termin rozpoczęcia zajęć i potwierdź zapis.',
    'robots' => 'noindex, nofollow',
])

<body>
    @include('layouts.navbar')

    <main id="main-content">
        <div class="lc-shell">
            @include('layouts.breadcrumbs', ['crumbs' => [['label' => 'Koszyk']]])

            <h1>Twój koszyk</h1>

            @include('layouts.session-error')
            @include('layouts.validation-error')

            @php
                // The booking window comes from the server, the same rule the
                // checkout enforces, so the picker and the validation agree.
                $earliestDate = \App\Models\Enrollment::earliestLessonDate()->toDateString();
                $latestDate = \App\Models\Enrollment::latestLessonDate()->toDateString();
            @endphp

            @if (empty($cartItems))
                <div class="lc-empty">
                    <h2>Twój koszyk jest pusty</h2>
                    <p>Otwórz stronę kursu, wybierz termin i dodaj go tutaj.</p>
                    <a href="{{ route('courses.index') }}" class="btn custom-btn">Zobacz kursy</a>
                </div>
            @else
                <div class="table-responsive lc-table-stack">
                    <table class="table lc-cart">
                        <caption>Kursy w koszyku: {{ count($cartItems) }}. Każdy ma własną datę rozpoczęcia, najpóźniej sześć miesięcy od dziś.</caption>
                        <thead>
                            <tr>
                                <th scope="col">Kurs</th>
                                <th scope="col">Data rozpoczęcia</th>
                                <th scope="col">Cena</th>
                                <th scope="col">Akcje</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cartItems as $courseId => $item)
                                @php $field = 'date-' . $courseId; @endphp
                                <tr>
                                    <th scope="row" class="lc-row-title">
                                        <span class="lc-who">
                                            <x-course-picture :course="$item['course']" class="lc-thumb" sizes="96px" />
                                            <span>
                                                <a href="{{ route('courses.show', $courseId) }}">{{ $item['course']->name }}</a>
                                                @if ($item['course']->teacher)
                                                    <span class="lc-who-note">Prowadzi {{ $item['course']->teacher->name }}</span>
                                                @endif
                                                <span class="lc-who-note">{{ \App\Support\Polish::lessons($item['course']->lessons->count()) }}, {{ \App\Support\Polish::hours($item['course']->minutes()) }}</span>
                                            </span>
                                        </span>
                                    </th>
                                    <td>
                                        <label class="lc-stack-label" for="{{ $field }}">
                                            Data rozpoczęcia
                                            <span class="lc-visually-hidden">kursu {{ $item['course']->name }}</span>
                                        </label>
                                        <input type="date" id="{{ $field }}" name="dates[{{ $courseId }}]" form="checkout-form"
                                               class="form-control date-input @error($field) is-invalid @enderror"
                                               value="{{ old('dates.' . $courseId, $item['selected_date']) }}" required
                                               min="{{ $earliestDate }}" max="{{ $latestDate }}"
                                               data-save="{{ route('cart.update', ['course_id' => $courseId]) }}"
                                               @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                        <span class="lc-field-error" id="{{ $field }}-error" @unless ($errors->has($field)) hidden @endunless>{{ $errors->first($field) }}</span>
                                        <span class="lc-hint" id="{{ $field }}-first" role="status">{{ $item['first_lesson'] ?? '' }}</span>
                                        @if ($item['starts'])
                                            <span class="lc-date-chips">
                                                @foreach ($item['starts'] as $start)
                                                    <button type="button" class="lc-chip" data-set-date="{{ $start->toDateString() }}" aria-controls="{{ $field }}" hidden><span class="lc-visually-hidden">Ustaw start: </span>{{ $start->locale('pl')->isoFormat('D MMMM') }}</button>
                                                @endforeach
                                            </span>
                                        @endif
                                    </td>
                                    <td data-label="Cena" class="lc-price">{{ \App\Support\Polish::price($item['course']->price) }}</td>
                                    <td class="lc-row-actions-cell">
                                        <form method="POST" action="{{ route('cart.remove', ['course_id' => $courseId]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                Usuń
                                                <span class="lc-visually-hidden">kurs {{ $item['course']->name }} z koszyka</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <form id="checkout-form" class="lc-checkout" action="{{ route('cart.checkout') }}" method="POST">
                    @csrf
                    <div>
                        <p class="lc-checkout-total">Razem <strong>{{ \App\Support\Polish::price($total) }}</strong></p>
                        <p id="cart-status" role="status">To cena kursów. Serwis nie pobiera płatności.</p>
                    </div>
                    <div class="lc-row-actions">
                        <a href="{{ route('courses.index') }}" class="btn lc-btn-secondary">Dodaj następny kurs</a>
                        <button type="submit" class="btn custom-btn">Potwierdź zapis</button>
                    </div>
                </form>
            @endif
        </div>
    </main>

    @include('layouts.footer')

    <script>
        /* A chosen date is kept at once, so it is still there after a visit to another page.
           Without scripts the dates go with the checkout form. */
        document.querySelectorAll('[data-save]').forEach(function (input) {
            input.addEventListener('change', async function () {
                var error = document.getElementById(input.id + '-error');
                var body = new FormData();
                body.append('_token', document.querySelector('meta[name="csrf-token"]').content);
                body.append('selected_date', input.value);

                var answer = await fetch(input.dataset.save, { method: 'POST', body: body, headers: { Accept: 'application/json' } }).catch(function () { return null; });
                if (!answer || (!answer.ok && answer.status !== 422)) {
                    return;
                }

                var data = await answer.json();
                var message = answer.ok ? '' : Object.values(data.errors)[0][0];
                document.getElementById(input.id + '-first').textContent = answer.ok ? data.first_lesson : '';
                error.textContent = message;
                error.hidden = !message;
                input.classList.toggle('is-invalid', Boolean(message));
                if (message) {
                    input.setAttribute('aria-invalid', 'true');
                    input.setAttribute('aria-describedby', error.id);
                } else {
                    input.removeAttribute('aria-invalid');
                    input.removeAttribute('aria-describedby');
                    document.getElementById('cart-status').textContent = 'Data zapisana w koszyku.';
                }
            });
        });
    </script>
</body>
</html>
