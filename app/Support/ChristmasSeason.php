<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * The weeks the public site wears its Christmas touches, set in config('lri.christmas'). They come down by themselves
 * when the season ends, so nobody has to remember to take them off.
 */
final class ChristmasSeason
{
    /**
     * Whether the touches show right now: from the start of the season until, but not at, its end.
     */
    public static function isOn(): bool
    {
        return now()->greaterThanOrEqualTo(self::startsAt()) && now()->lessThan(self::endsAt());
    }

    /**
     * Whole seconds until the touches come down, so a page left open can take them down at the same moment.
     */
    public static function secondsLeft(): int
    {
        return self::endsAt()->getTimestamp() - now()->getTimestamp();
    }

    private static function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(config('lri.christmas.starts_at'), config('lri.christmas.timezone'));
    }

    private static function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse(config('lri.christmas.ends_at'), config('lri.christmas.timezone'));
    }
}
