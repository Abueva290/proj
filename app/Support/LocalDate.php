<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Timestamps are stored in UTC, but a "day" for the branch is a day in Manila.
 */
class LocalDate
{
    public static function timezone(): string
    {
        return config('lemongrass.timezone');
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone())->startOfDay();
    }

    public static function startOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, self::timezone())->startOfDay()->utc();
    }

    public static function endOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, self::timezone())->endOfDay()->utc();
    }
}
