@include('layouts.error-page', [
    'code' => 429,
    'heading' => 'Za dużo prób',
    'text' => 'Odczekaj minutę i spróbuj ponownie.',
])
