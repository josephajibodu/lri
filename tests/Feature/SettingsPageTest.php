<?php

use App\Enums\StaffRole;
use App\Filament\Pages\Settings;
use App\Models\Activity;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('both switches start off', function () {
    expect(SiteSettings::isOn(SiteSettings::HeadsetDeskOpen))->toBeFalse()
        ->and(SiteSettings::isOn(SiteSettings::BarracksRegistrationOpen))->toBeFalse();
});

test('opening the headset desk in Settings lets desk staff in straight away, and is logged', function () {
    $volunteer = User::factory()->deskStaff()->create();
    $this->actingAs($volunteer)->get('/admin/headset-desk')->assertForbidden();

    $this->actingAs(User::factory()->withRole(StaffRole::Admin)->create());
    Livewire::test(Settings::class)
        ->assertSet('data.headset_desk_open', false)
        ->set('data.headset_desk_open', true)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Activity::query()->where('description', 'Opened the headset desk to everyone with it in their role')->exists())->toBeTrue();

    app()->forgetInstance(SiteSettings::class);
    $this->actingAs($volunteer)->get('/admin/headset-desk')->assertOk();
});

test('opening the barracks permit sign-up in Settings brings its pages back', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(Settings::class)
        ->set('data.barracks_registration_open', true)
        ->call('save');

    app()->forgetInstance(SiteSettings::class);
    expect(SiteSettings::isOn(SiteSettings::BarracksRegistrationOpen))->toBeTrue();
});

test('a switch keeps its value after it’s saved, read fresh from the database', function () {
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, true);
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, false);
    app()->forgetInstance(SiteSettings::class);

    expect(SiteSettings::isOn(SiteSettings::HeadsetDeskOpen))->toBeFalse()
        ->and(Setting::query()->count())->toBe(1);
});

test('saving without changing anything adds nothing to the activity log', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $before = Activity::query()->count();

    Livewire::test(Settings::class)->call('save');

    expect(Activity::query()->count())->toBe($before);
});
