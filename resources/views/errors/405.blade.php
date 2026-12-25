@include('layouts.error-page', [
    'code' => 405,
    'heading' => 'Niedozwolona metoda',
    'text' => 'Ta operacja nie jest dozwolona pod tym adresem. Wróć na stronę główną i spróbuj jeszcze raz.',
])
