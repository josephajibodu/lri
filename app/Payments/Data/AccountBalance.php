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
}
