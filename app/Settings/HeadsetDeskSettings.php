<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Switches for the headset desk, changed on the Settings page in the admin. Check-in itself is switched on per ticket
 * type, on its page.
 */
class HeadsetDeskSettings extends Settings
{
    /**
     * Whether everyone whose roles include the headset desk can open it, along with the check-in scanner. While it's
     * off, only super admins can.
     */
    public bool $open;

    public static function group(): string
    {
        return 'headset_desk';
    }
}
