<?php

use App\Support\ChristmasSeason;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the Christmas touches show through Christmas Day and come down at 11:59 PM Ibadan time', function (string $ibadanTime, bool $isOn) {
    $this->travelTo(CarbonImmutable::parse($ibadanTime, 'Africa/Lagos'));

    expect(ChristmasSeason::isOn())->toBe($isOn);
})->with([
    'the night before the season' => ['2026-11-30 23:59:59', false],
    'the first minute of the season' => ['2026-12-01 00:00', true],
    'Christmas Day afternoon' => ['2026-12-25 15:00', true],
    'the last second before they come down' => ['2026-12-25 23:58:59', true],
    'the minute they come down' => ['2026-12-25 23:59', false],
    'Boxing Day' => ['2026-12-26 09:00', false],
    'next December' => ['2027-12-20 12:00', false],
]);

test('the seconds left count down to 11:59 PM on Christmas Day', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 23:00', 'Africa/Lagos'));

    expect(ChristmasSeason::secondsLeft())->toBe(3540);
});

test('the site wears a Santa hat on both logos, lights under the header and a greeting in the footer over Christmas', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-17 09:00', 'Africa/Lagos'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([
            '<span class="brand-mark">', 'class="brand-logo"', 'class="xmas-hat"',
            'class="xmas-lights"',
            '<span class="foot-mark">', 'class="foot-logo"', 'class="xmas-hat"',
            'Merry Christmas from all of us at LRI',
        ], false);
});

test('the site is back to its usual logo, header and footer once Christmas is over', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 23:59', 'Africa/Lagos'));

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('class="brand-logo"', false)
        ->assertSee('class="foot-logo"', false)
        ->assertDontSee('xmas-', false)
        ->assertDontSee('class="brand-mark"', false)
        ->assertDontSeeText('Merry Christmas');
});

test('every Christmas touch tells the page how long it has left, so a page left open takes them all down', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 23:00', 'Africa/Lagos'));

    $response = $this->get(route('home'))->assertOk();

    expect(substr_count($response->getContent(), 'data-christmas="3540"'))->toBe(4);
});
