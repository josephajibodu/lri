<?php

namespace App\Enums;

/**
 * What the headset scanner says about a ticket. On the check-in side a paid, named ticket gets one headset, once. On
 * the check-out side a ticket that got a headset hands it back, once.
 */
enum TicketScanResult: string
{
    /** Paid, named and no headset yet: hand one over, with everything else they get. */
    case HeadsetGiven = 'headset_given';

    /** Would get a headset, but check-in hasn't opened for its ticket type, so nothing was recorded. */
    case ValidPractice = 'valid_practice';

    case AlreadyGiven = 'already_given';
    case NotNamed = 'not_named';
    case NotPaid = 'not_paid';
    case Refunded = 'refunded';
    case Disputed = 'disputed';
    case TestPayment = 'test_payment';
    case NotFound = 'not_found';

    /** The headset given on this ticket has come back. */
    case HeadsetReturned = 'headset_returned';

    case NoHeadsetGiven = 'no_headset_given';
    case AlreadyReturned = 'already_returned';

    /**
     * Whether the scan went through: a headset can be handed over, or was taken back.
     */
    public function isValid(): bool
    {
        return in_array($this, [self::HeadsetGiven, self::ValidPractice, self::HeadsetReturned], true);
    }

    /**
     * The big word on the scanner's screen.
     */
    public function heading(): string
    {
        return match ($this) {
            self::HeadsetGiven => 'Give headset',
            self::ValidPractice => 'Valid',
            self::AlreadyGiven => 'Already has one',
            self::NotNamed => 'Needs a name',
            self::NotPaid => 'Not paid',
            self::Refunded => 'Refunded',
            self::Disputed => 'Payment disputed',
            self::TestPayment => 'Test ticket',
            self::NotFound => 'Not a ticket',
            self::HeadsetReturned => 'Returned',
            self::NoHeadsetGiven => 'No headset given',
            self::AlreadyReturned => 'Already returned',
        };
    }

    /**
     * The result for a ticket's order on the check-in side, when the ticket hasn't had a headset yet.
     */
    public static function forOrderStatus(OrderStatus $status): self
    {
        return match ($status) {
            OrderStatus::Paid => self::HeadsetGiven,
            OrderStatus::Pending, OrderStatus::Abandoned => self::NotPaid,
            OrderStatus::Refunded => self::Refunded,
            OrderStatus::Disputed => self::Disputed,
            OrderStatus::TestPayment => self::TestPayment,
        };
    }
}
