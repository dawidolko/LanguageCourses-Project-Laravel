<?php

namespace App\Support;

use Illuminate\Database\Connectors\SQLiteConnector as LaravelConnector;
use PDO;

/**
 * SQLite with a LIKE that ignores the case of every letter. SQLite's own
 * version knows only A to Z, so a search for "Świat" would miss "świat",
 * which MySQL finds. With "escape '!'" a % or _ after the sign is an ordinary
 * character. Bound in AppServiceProvider.
 */
final class SqliteConnector extends LaravelConnector
{
    public function connect(array $config): PDO
    {
        $connection = parent::connect($config);
        $create = method_exists($connection, 'createFunction') ? 'createFunction' : 'sqliteCreateFunction';
        $connection->{$create}('like', self::like(...), 2);
        $connection->{$create}('like', self::like(...), 3);

        return $connection;
    }

    public static function like(?string $pattern, ?string $value, ?string $escape = null): ?int
    {
        if ($pattern === null || $value === null) {
            return null;
        }
        $regex = '';
        for ($i = 0, $letters = mb_str_split($pattern); $i < count($letters); $i++) {
            $regex .= match (true) {
                $escape !== null && $letters[$i] === $escape && isset($letters[$i + 1]) => preg_quote($letters[++$i], '/'),
                $letters[$i] === '%' => '.*',
                $letters[$i] === '_' => '.',
                default => preg_quote($letters[$i], '/'),
            };
        }

        return preg_match('/^'.$regex.'$/isu', $value) ? 1 : 0;
    }
}
