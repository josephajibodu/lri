<?php

namespace App\Payments\Data;

use App\Enums\PayoutStatus;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * One withdrawal from the provider to a bank account. The amount is what reaches the bank, the fee is the provider's
 * charge for sending it, and the total is what left the balance, which is both together.
 */
final readonly class Payout
{
    public function __construct(
        public string $id,
        public PayoutStatus $status,
        public Money $amount,
        public Money $fee,
        public Money $totalDebited,
        public ?string $reference,
        public ?CarbonImmutable $createdAt,
        public ?CarbonImmutable $completedAt,
        public ?string $failureReason = null,
    ) {}
}
