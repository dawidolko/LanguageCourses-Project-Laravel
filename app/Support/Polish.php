<?php

namespace App\Support;

use Carbon\CarbonInterface;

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

    /** The length of a course or a lesson plan: 12 godzin, 13,5 godziny. */
    public static function hours(int $minutes): string
    {
        if ($minutes % 60 === 0) {
            return self::count(intdiv($minutes, 60), 'godzina', 'godziny', 'godzin');
        }

        return rtrim(rtrim(number_format($minutes / 60, 2, ',', ''), '0'), ',').' godziny';
    }

    /** A price in whole zlotys; a course without one costs nothing. */
    public static function price(int $zlotys): string
    {
        return $zlotys === 0 ? 'Bezpłatnie' : number_format($zlotys, 0, ',', "\u{00A0}")."\u{00A0}zł";
    }

    /** The day a lesson falls on: wtorek, 5 stycznia (with the year when asked for). */
    public static function day(CarbonInterface $date, bool $year = false): string
    {
        return $date->copy()->locale('pl')->isoFormat($year ? 'dddd, D MMMM YYYY' : 'dddd, D MMMM');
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
