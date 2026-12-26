<?php

namespace App\Support;

/**
 * The levels of the Common European Framework that the courses use, from the
 * first words to an advanced course, each with what a learner can do at it.
 */
final class Levels
{
    public const ALL = [
        'A1' => [
            'name' => 'początkujący',
            'text' => 'Rozumiesz i używasz prostych zwrotów z życia codziennego. Umiesz się przedstawić i zapytać o podstawowe rzeczy, jeśli rozmówca mówi wolno.',
            'signs' => ['Przedstawiasz siebie i swoją rodzinę.', 'Zamawiasz kawę i pytasz o cenę.', 'Czytasz krótkie napisy, menu i rozkład jazdy.'],
        ],
        'A2' => [
            'name' => 'podstawowy',
            'text' => 'Radzisz sobie w typowych sytuacjach: zakupy, praca, najbliższa okolica. Opowiadasz prostymi zdaniami o tym, co było i co planujesz.',
            'signs' => ['Opowiadasz, co robiłeś w weekend.', 'Umawiasz wizytę i zmieniasz jej termin.', 'Rozumiesz krótkie wiadomości i ogłoszenia.'],
        ],
        'B1' => [
            'name' => 'średni',
            'text' => 'Rozmawiasz na znane tematy bez przygotowania. Opisujesz doświadczenia i plany, uzasadniasz zdanie i dogadasz się w większości sytuacji w podróży.',
            'signs' => ['Włączasz się w rozmowę o pracy i zainteresowaniach.', 'Piszesz spójny mail.', 'Rozumiesz główny wątek filmu lub audycji.'],
        ],
        'B2' => [
            'name' => 'wyższy średni',
            'text' => 'Rozmawiasz płynnie i spontanicznie, także z osobami, dla których to język ojczysty. Rozumiesz artykuły o sprawach współczesnych i bronisz swojego stanowiska.',
            'signs' => ['Argumentujesz i odpowiadasz na zarzuty.', 'Oglądasz filmy bez polskich napisów.', 'Piszesz dłuższy tekst z tezą i wnioskiem.'],
        ],
        'C1' => [
            'name' => 'zaawansowany',
            'text' => 'Mówisz swobodnie, dobierasz styl do sytuacji i rozumiesz długie, wymagające teksty razem z tym, co powiedziano między wierszami.',
            'signs' => ['Prowadzisz spotkanie i podsumowujesz spór.', 'Wyczuwasz ironię i zmianę tonu.', 'Piszesz teksty formalne i specjalistyczne.'],
        ],
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::ALL);
    }

    public static function name(?string $code): ?string
    {
        return self::ALL[$code]['name'] ?? null;
    }

    /** How many steps lie between two levels; an unknown level is the farthest. */
    public static function distance(?string $from, ?string $to): int
    {
        $codes = array_flip(self::codes());

        return isset($codes[$from], $codes[$to]) ? abs($codes[$from] - $codes[$to]) : count($codes);
    }
}
