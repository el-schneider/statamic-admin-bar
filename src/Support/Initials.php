<?php

declare(strict_types=1);

namespace ElSchneider\StatamicAdminBar\Support;

final class Initials
{
    public static function from(?string $value): string
    {
        $trimmed = trim((string) $value);

        if ($trimmed === '') {
            return '??';
        }

        $parts = preg_split('/\s+/u', $trimmed, -1, PREG_SPLIT_NO_EMPTY);

        if ($parts === false || $parts === []) {
            return '??';
        }

        if (count($parts) >= 2) {
            $first = mb_substr($parts[0], 0, 1, 'UTF-8');
            $second = mb_substr($parts[1], 0, 1, 'UTF-8');

            return mb_strtoupper($first.$second, 'UTF-8');
        }

        $word = $parts[0];
        $first = mb_substr($word, 0, 1, 'UTF-8');
        $second = mb_substr($word, 1, 1, 'UTF-8');

        return mb_strtoupper($second !== '' ? $first.$second : $first.$first, 'UTF-8');
    }
}
