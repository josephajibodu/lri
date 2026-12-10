<?php

namespace App\Mail\Broadcasts;

use Illuminate\Support\Collection;

/**
 * The event emails organisers can send, as listed in config('lri.broadcasts').
 */
final class Broadcasts
{
    /**
     * Every one of them, keyed by its key.
     *
     * @return Collection<string, Broadcast>
     */
    public static function all(): Collection
    {
        return collect(config('lri.broadcasts', []))
            ->map(fn (string $class): Broadcast => app($class))
            ->keyBy(fn (Broadcast $broadcast): string => $broadcast->key());
    }

    /**
     * The one with this key, if there is one.
     */
    public static function find(string $key): ?Broadcast
    {
        return self::all()->get($key);
    }
}
