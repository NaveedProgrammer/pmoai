<?php

namespace App\Support;

class Percent
{
    public static function clamp(null|int|float|string $value, int $decimals = 2): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round(max(0, min(100, (float) $value)), $decimals);
    }

    public static function clampInt(null|int|float|string $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) max(0, min(100, (int) round((float) $value)));
    }
}