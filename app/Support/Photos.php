<?php

namespace App\Support;

/**
 * The photographs of the site: files in public/img/places and their place,
 * author and licence in config/photos.php. The credits page and the pictures
 * read the same list, so no photograph is shown without its author.
 */
final class Photos
{
    public const WIDTHS = [640, 1280];

    public static function exists(?string $key): bool
    {
        return $key !== null && config("photos.$key") !== null;
    }

    public static function url(string $key, int $width): string
    {
        return asset("img/places/$key-$width.webp");
    }

    public static function srcset(string $key): string
    {
        return implode(', ', array_map(fn (int $width) => self::url($key, $width)." {$width}w", self::WIDTHS));
    }

    /** @return array{place: string, alt: string, title: string, author: string, licence: string, licence_url: string, source: string} */
    public static function info(string $key): array
    {
        return config("photos.$key");
    }
}
