<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The headset desk and barracks permit switches, which used to be HEADSET_DESK_OPEN and BARRACKS_REGISTRATION_OPEN
     * in the environment. Both start off, as they were; organisers switch them on from Settings in the admin.
     */
    public function up(): void
    {
        $this->migrator->add('headset_desk.open', false);
        $this->migrator->add('barracks_registration.open', false);
    }
};
