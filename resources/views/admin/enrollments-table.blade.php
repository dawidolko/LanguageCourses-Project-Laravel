{{-- Enrolments as a table, for the dashboard (without actions) and for the full list. Expects $enrollments, $caption and $actions. --}}
<div class="table-responsive lc-table-stack">
    <table class="table">
        <caption>{{ $caption }}</caption>
        <thead>
            <tr>
                <th scope="col">Zapis</th>
                <th scope="col">Użytkownik</th>
                <th scope="col">Kurs</th>
                <th scope="col">Data rozpoczęcia</th>
                <th scope="col">Status</th>
                @if ($actions)
                    <th scope="col">Akcje</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($enrollments as $enrollment)
                @php
                    $course = $enrollment->course();
                    $lessonDate = $enrollment->lesson_date;
                @endphp
                <tr>
                    <th scope="row" class="lc-row-title"><a href="{{ route('admin.enrollments.edit', $enrollment->id) }}">Zapis {{ $enrollment->id }}</a></th>
                    <td data-label="Użytkownik"><span class="lc-who"><x-avatar :user="$enrollment->user" /><span>{{ $enrollment->user->name ?? 'Konto usunięte' }}</span></span></td>
                    <td data-label="Kurs">{{ $course->name ?? 'Kurs niedostępny' }}</td>
                    <td data-label="Data rozpoczęcia">
                        @if ($lessonDate)
                            <time datetime="{{ $lessonDate->toDateString() }}">
                                {{ $lessonDate->format('d.m.Y') }}
                            </time>
                        @else
                            Brak terminu
                        @endif
                    </td>
                    <td data-label="Status"><span class="lc-status lc-status--{{ $enrollment->status }}">{{ __('status_'.$enrollment->status) }}</span></td>
                    @if ($actions)
                    <td class="lc-row-actions-cell">
                        <div class="lc-row-actions">
                            <a href="{{ route('admin.enrollments.edit', $enrollment->id) }}"
                               class="btn btn-info btn-sm">
                                Edytuj
                                <span class="lc-visually-hidden">zapis numer {{ $enrollment->id }}</span>
                            </a>
                            <form action="{{ route('admin.enrollments.delete', $enrollment->id) }}"
                                  method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Czy na pewno chcesz usunąć ten zapis?')">
                                    Usuń
                                    <span class="lc-visually-hidden">zapis numer {{ $enrollment->id }}</span>
                                </button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

