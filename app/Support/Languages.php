<?php

namespace App\Support;

/**
 * What the site knows about a language beyond its Polish label in the
 * database: the code for the lang attribute, the direction of its writing, the
 * flag kept in storage/app/public/img and the adverb ("po angielsku"). A
 * language an administrator adds by hand works without an entry; it has no flag.
 */
final class Languages
{
    private const KNOWN = [
        'Angielski' => ['en', 'english', 'po angielsku'],
        'Arabski' => ['ar', 'arabic', 'po arabsku'],
        'Chiński' => ['zh-Hans', 'mandarin', 'po chińsku'],
        'Francuski' => ['fr', 'french', 'po francusku'],
        'Grecki' => ['el', 'greek', 'po grecku'],
        'Hiszpański' => ['es', 'spanish', 'po hiszpańsku'],
        'Japoński' => ['ja', 'japanese', 'po japońsku'],
        'Koreański' => ['ko', 'korean', 'po koreańsku'],
        'Niderlandzki' => ['nl', 'dutch', 'po niderlandzku'],
        'Niemiecki' => ['de', 'german', 'po niemiecku'],
        'Portugalski' => ['pt', 'portuguese', 'po portugalsku'],
        'Rosyjski' => ['ru', 'russian', 'po rosyjsku'],
        'Szwedzki' => ['sv', 'swedish', 'po szwedzku'],
        'Turecki' => ['tr', 'turkish', 'po turecku'],
        'Włoski' => ['it', 'italian', 'po włosku'],
    ];

    public static function code(string $label): ?string
    {
        return self::KNOWN[$label][0] ?? null;
    }

    public static function direction(string $label): string
    {
        return self::code($label) === 'ar' ? 'rtl' : 'ltr';
    }

    public static function flag(string $label): ?string
    {
        return isset(self::KNOWN[$label]) ? asset('storage/img/courses/'.self::KNOWN[$label][1].'.jpg') : null;
    }

    public static function adverb(string $label): string
    {
        return self::KNOWN[$label][2] ?? 'w tym języku';
    }
}
