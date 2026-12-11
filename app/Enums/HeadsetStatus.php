<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a ticket's headset stands: never handed over, out with its holder (checked in), or handed back (checked out).
 */
enum HeadsetStatus: string implements HasDescription, HasLabel
{
    case NotGiven = 'not_given';
    case Given = 'given';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return match ($this) {
            self::NotGiven => 'Not given',
            self::Given => 'Checked in (headset given)',
            self::Returned => 'Checked out (headset returned)',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::NotGiven => 'Clears both times, so the ticket can be given a headset again.',
            self::Given => 'The holder has a headset. Any return is cleared.',
            self::Returned => 'The headset has come back.',
        };
    }
}
