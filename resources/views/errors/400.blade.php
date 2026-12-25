@include('layouts.error-page', [
    'code' => 400,
    'heading' => 'Nieprawidłowe żądanie',
    'text' => 'Serwer nie zrozumiał tego żądania. Sprawdź adres i spróbuj ponownie.',
])
