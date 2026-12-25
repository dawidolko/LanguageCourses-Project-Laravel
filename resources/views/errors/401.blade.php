@include('layouts.error-page', [
    'code' => 401,
    'heading' => 'Wymagane logowanie',
    'text' => 'Ta strona jest dostępna tylko dla zalogowanych użytkowników.',
])
