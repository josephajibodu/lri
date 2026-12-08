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

    /**
     * The withdrawal as plain values, so it can be cached: the cache won't rebuild objects it reads back.
     *
     * @return array{id: string, status: string, amount: int, fee: int, total_debited: int, currency: string, reference: ?string, created_at: ?string, completed_at: ?string, failure_reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'amount' => $this->amount->amount,
            'fee' => $this->fee->amount,
            'total_debited' => $this->totalDebited->amount,
            'currency' => $this->totalDebited->currency,
            'reference' => $this->reference,
            'created_at' => $this->createdAt?->toIso8601String(),
            'completed_at' => $this->completedAt?->toIso8601String(),
            'failure_reason' => $this->failureReason,
        ];
    }

    /**
     * A withdrawal back from what toArray() gave.
     *
     * @param  array{id: string, status: string, amount: int, fee: int, total_debited: int, currency: string, reference: ?string, created_at: ?string, completed_at: ?string, failure_reason: ?string}  $payout
     */
    public static function fromArray(array $payout): self
    {
        return new self(
            id: $payout['id'],
            status: PayoutStatus::from($payout['status']),
            amount: Money::of($payout['amount'], $payout['currency']),
            fee: Money::of($payout['fee'], $payout['currency']),
            totalDebited: Money::of($payout['total_debited'], $payout['currency']),
            reference: $payout['reference'],
            createdAt: $payout['created_at'] === null ? null : CarbonImmutable::parse($payout['created_at']),
            completedAt: $payout['completed_at'] === null ? null : CarbonImmutable::parse($payout['completed_at']),
            failureReason: $payout['failure_reason'],
        );
    }
}
