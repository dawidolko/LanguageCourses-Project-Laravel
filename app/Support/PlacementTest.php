<?php

namespace App\Support;

/**
 * The short placement test. The answers travel in the address (p1 to p12) and
 * the result is counted from them, so nothing about the visitor is stored.
 *
 * A level is passed with two right answers out of three. The course to start
 * with is at the first level that was not passed, or at C1 when all were.
 */
final class PlacementTest
{
    private const TO_PASS = 2;

    /** @return array<string, string> slug => language label */
    public static function languages(): array
    {
        return array_map(fn (array $test) => $test['language'], self::data());
    }

    /** @return list<array{level: string, sentence: string, answers: list<string>, right: int, why: string}> */
    public static function questions(string $slug): array
    {
        $questions = [];
        foreach (self::data()[$slug]['questions'] ?? [] as $level => $items) {
            foreach ($items as [$sentence, $answers, $right, $why]) {
                $questions[] = compact('level', 'sentence', 'answers', 'right', 'why');
            }
        }

        return $questions;
    }

    /**
     * The answers of an address: question number => index. Anything that is not an answer counts as "I do not know".
     *
     * @return array<int, int>
     */
    public static function answers(string $slug, array $query): array
    {
        $answers = [];
        foreach (self::questions($slug) as $index => $question) {
            $value = $query['p'.($index + 1)] ?? null;
            if (is_string($value) && ctype_digit($value) && isset($question['answers'][(int) $value]) && strlen($value) === 1) {
                $answers[$index + 1] = (int) $value;
            }
        }

        return $answers;
    }

    /**
     * @param  array<int, int>  $answers
     * @return array{level: string, right: int, total: int, scores: array<string, array{right: int, total: int, passed: bool}>}
     */
    public static function result(string $slug, array $answers): array
    {
        $scores = [];
        foreach (self::questions($slug) as $index => $question) {
            $score = $scores[$question['level']] ?? ['right' => 0, 'total' => 0];
            $score['total']++;
            $score['right'] += ($answers[$index + 1] ?? null) === $question['right'] ? 1 : 0;
            $scores[$question['level']] = $score;
        }
        $scores = array_map(fn (array $score) => $score + ['passed' => $score['right'] >= self::TO_PASS], $scores);
        $failed = array_key_first(array_filter($scores, fn (array $score) => ! $score['passed']));

        return [
            'level' => $failed ?? 'C1',
            'right' => array_sum(array_column($scores, 'right')),
            'total' => array_sum(array_column($scores, 'total')),
            'scores' => $scores,
        ];
    }

    private static function data(): array
    {
        static $data;

        return $data ??= require resource_path('data/placement.php');
    }
}
