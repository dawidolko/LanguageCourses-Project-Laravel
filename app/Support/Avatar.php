<?php

namespace App\Support;

use App\Models\User;

/**
 * The initials avatar of a person who has not uploaded a picture
 * (resources/views/components/avatar.blade.php).
 *
 * The colour comes from the name, so one person has one colour on every page.
 * Every ink carries white letters at 4.5:1 or more in both themes
 * (tests/Unit/AvatarTest.php).
 */
final class Avatar
{
    public const INKS = [
        '#2f3fbf', '#1f5f8b', '#0e6358', '#2c6b45', '#566012',
        '#7a5200', '#8f3d12', '#a1303a', '#8a2f55', '#4a5578',
    ];

    /** First letters of the first and the last word; a question mark when there is no name. */
    public static function initials(string $name): string
    {
        $words = preg_split('/[^\pL\pN]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return '?';
        }
        $letters = mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : '');

        return mb_strtoupper($letters);
    }

    public static function ink(string $name): string
    {
        return self::INKS[crc32(mb_strtolower(trim($name))) % count(self::INKS)];
    }

    /** Address of the picture the person uploaded, or null. */
    public static function picture(?User $user): ?string
    {
        return $user?->hasOwnPicture() ? asset($user->avatar) : null;
    }
}
