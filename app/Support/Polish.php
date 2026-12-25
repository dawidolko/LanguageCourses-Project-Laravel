<?php

namespace App\Support;

/**
 * Polish plural forms for the views and the search descriptions.
 *
 * Polish has three forms: one (1 kurs), few (2-4, 22-24... kursy) and many
 * (0, 5-21, 25... kursów). The copy is written in Polish in the views, and
 * this helper keeps it correct whatever locale the deployment sets.
 */
final class Polish
{
    /** The number with the right form of the word: 2 lekcje. */
    public static function count(int $count, string $one, string $few, string $many): string
    {
        return $count.' '.self::plural($count, $one, $few, $many);
    }

    public static function lessons(int $count): string
    {
        return self::count($count, 'lekcja', 'lekcje', 'lekcji');
    }

    public static function plural(int $count, string $one, string $few, string $many): string
    {
        if ($count === 1) {
            return $one;
        }
        $last = $count % 10;
        $lastTwo = $count % 100;

        return $last >= 2 && $last <= 4 && ($lastTwo < 12 || $lastTwo > 14) ? $few : $many;
    }
}
