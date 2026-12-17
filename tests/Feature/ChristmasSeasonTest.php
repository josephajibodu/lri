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
