<?php

namespace App\Enums;

/**
 * Which side of the headset scanner a ticket was scanned on.
 */
enum ScanMode: string
{
    /** Hand a headset over. */
    case CheckIn = 'check_in';

    /** Take a headset back. */
    case CheckOut = 'check_out';
}
