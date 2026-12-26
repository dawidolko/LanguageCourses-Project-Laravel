<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Http\Request;

/**
 * The filters of the catalogue, read from the address. A value that is not on
 * the list (or not plain text) is no filter, so any address opens the page and
 * the form always shows what is really applied.
 * active: The filters that narrow the list; the order does not.
 */
final class CourseFilters
{
    public const EMPTY = ['name' => '', 'language' => '', 'level' => '', 'price' => 0, 'length' => '', 'sort' => 'name'];

    public static function from(Request $request): array
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $known = fn (string $key, array $values, string $default = '') => in_array($text($key), $values, true) ? $text($key) : $default;

        return [
            'name' => mb_substr($text('name'), 0, 100),
            'language' => mb_substr($text('language'), 0, 100),
            'level' => $known('level', Levels::codes()),
            'price' => (int) $known('price', array_map('strval', Course::PRICE_LIMITS), '0'),
            'length' => $known('length', array_keys(Course::LENGTHS)),
            'sort' => $known('sort', array_keys(Course::SORTS), 'name'),
        ];
    }

    public static function active(array $filters): array
    {
        return array_filter(array_diff_key($filters, ['sort' => true]));
    }
}
