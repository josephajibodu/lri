<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Switches for the barracks permit sign-up, changed on the Settings page in the admin. The permit form's wording
 * stays in config/lri.php.
 */
class BarracksRegistrationSettings extends Settings
{
    /**
     * Whether members can fill in the permit form. While it's off, its pages answer "not found" and it's hidden from
     * the admin. Saved registrations are kept.
     */
    public bool $open;

    public static function group(): string
    {
        return 'barracks_registration';
    }
}
