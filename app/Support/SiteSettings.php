<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * The site's switches, kept in the settings table so organisers can change them on the Settings page without a
 * redeploy. Each is named "group.name", such as "headset_desk.open". They're read from the database once per request.
 */
class SiteSettings
{
    public const string HeadsetDeskOpen = 'headset_desk.open';

    public const string BarracksRegistrationOpen = 'barracks_registration.open';

    /**
     * @var Collection<string, mixed>|null
     */
    private ?Collection $values = null;

    /**
     * Whether a switch is on. A switch that has never been saved is off.
     */
    public static function isOn(string $key): bool
    {
        return (bool) app(self::class)->get($key, false);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values()->get($key, $default);
    }

    public function set(string $key, mixed $value): void
    {
        [$group, $name] = explode('.', $key, 2);

        Setting::query()->updateOrCreate(['group' => $group, 'name' => $name], ['value' => $value]);

        $this->values()->put($key, $value);
    }

    /**
     * @return Collection<string, mixed>
     */
    private function values(): Collection
    {
        return $this->values ??= Setting::query()->get()->mapWithKeys(
            fn (Setting $setting): array => ["{$setting->group}.{$setting->name}" => $setting->value],
        );
    }
}
