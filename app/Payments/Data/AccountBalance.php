<?php

namespace App\Payments\Data;

use App\Support\Money;

/**
 * What the provider is holding for us in one currency. Available can be withdrawn now. Pending hasn't settled yet,
 * and held is kept back as a reserve or for disputes.
 */
final readonly class AccountBalance
{
    public function __construct(
        public Money $available,
        public Money $pending,
        public Money $held,
    ) {}

    /**
     * Everything the provider holds for us, whether or not it can be withdrawn yet.
     */
    public function total(): Money
    {
        return Money::of($this->available->amount + $this->pending->amount + $this->held->amount, $this->available->currency);
    }

    /**
     * The balance as plain values, so it can be cached: the cache won't rebuild objects it reads back.
     *
     * @return array{available: int, pending: int, held: int, currency: string}
     */
    public function toArray(): array
    {
        return [
            'available' => $this->available->amount,
            'pending' => $this->pending->amount,
            'held' => $this->held->amount,
            'currency' => $this->available->currency,
        ];
    }

    /**
     * A balance back from what toArray() gave.
     *
     * @param  array{available: int, pending: int, held: int, currency: string}  $balance
     */
    public static function fromArray(array $balance): self
    {
        return new self(
            available: Money::of($balance['available'], $balance['currency']),
            pending: Money::of($balance['pending'], $balance['currency']),
            held: Money::of($balance['held'], $balance['currency']),
        );
    }
}
