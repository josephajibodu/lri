<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a withdrawal from the payment provider to the bank stands, in our own words.
 */
enum PayoutStatus: string implements HasColor, HasLabel
{
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    /**
     * Whether the money has left the provider balance (or is leaving it). A failed withdrawal gives it back.
     */
    public function tookMoney(): bool
    {
        return $this !== self::Failed;
    }

    public function label(): string
    {
        return match ($this) {
            self::Processing => 'On its way',
            self::Completed => 'In the bank',
            self::Failed => 'Failed',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Processing => 'warning',
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }
}
