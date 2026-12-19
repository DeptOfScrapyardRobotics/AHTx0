<?php

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT10;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT20;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT30;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0Exception;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0Reading;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Breakouts\AHTx0Status;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Tests\Support\FakeAHTChip;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;

it('boots a calibrated AHT30 with a soft reset alone', function (): void {
    [$aht, $chip] = sensor(AHT30::class);

    expect($aht)->toBeInstanceOf(Sensor::class)
        ->and($aht->hasBooted())->toBeTrue()
        ->and($chip->writes)->toBe(['ba']);
});

it('turns calibration on when the status says it is off, with each chip\'s own command', function (string $class, string $initialize): void {
    [$aht, $chip] = sensor($class, fn (FakeAHTChip $chip) => $chip->calibrated = false);

    expect($chip->writes)->toBe(['ba', $initialize])
        ->and($aht->status()->calibrated)->toBeTrue();
})->with([
    'AHT10' => [AHT10::class, 'e10800'],
    'AHT20' => [AHT20::class, 'be0800'],
    'AHT30' => [AHT30::class, 'be0800'],
]);

it('refuses a chip that will not calibrate', function (): void {
    sensor(AHT20::class, function (FakeAHTChip $chip): void {
        $chip->calibrated = false;
        $chip->calibrates = false;
    });
})->throws(AHTx0Exception::class, 'status byte reads 0x10');

it('refuses a sensor that is not on the bus at boot', function (): void {
    sensor(AHT30::class, fn (FakeAHTChip $chip) => $chip->present = false);
})->throws(AHTx0Exception::class, 'command SOFT_RESET: the bus did not take it');

it('measures: a trigger, then whole frames until the busy bit clears', function (): void {
    [$aht, $chip] = sensor(AHT30::class);
    $chip->reads = [];

    $reading = $aht->measure();

    expect($chip->writes)->toBe(['ba', 'ac3300'])
        ->and($chip->reads)->toBe([7, 7, 7])
        ->and($reading->relative_humidity)->toEqualWithDelta(48.52, 0.01)
        ->and($reading->celsius)->toEqualWithDelta(25.84, 0.01)
        ->and($reading->status->calibrated)->toBeTrue();
});

it('reads the AHT10\'s six-byte frames, which carry no checksum', function (): void {
    [$aht, $chip] = sensor(AHT10::class, fn (FakeAHTChip $chip) => $chip->corrupt_crc = true);
    $chip->reads = [];

    $aht->measure();

    expect($chip->reads)->toBe([6, 6, 6]);
});

it('refuses a frame whose checksum does not match', function (): void {
    [$aht, $chip] = sensor(AHT30::class);
    $chip->corrupt_crc = true;

    $aht->measure();
})->throws(AHTx0Exception::class, 'failed its CRC');

it('splits a measurement for an event loop: collect() is null while the chip is busy', function (): void {
    [$aht, $chip] = sensor(AHT20::class);

    $aht->trigger();

    expect($aht->collect())->toBeNull()
        ->and($aht->collect())->toBeNull()
        ->and($aht->collect())->toBeInstanceOf(AHTx0Reading::class);
});

it('gives up on a measurement still busy after twice the datasheet time', function (): void {
    [$aht, $chip] = sensor(AHT30::class);
    $chip->busy_reads = 1_000;

    $aht->measure();
})->throws(AHTx0Exception::class, 'still busy after 160 ms');

it('converts a reading', function (): void {
    $reading = new AHTx0Reading(50.0, 25.0);

    expect($reading->fahrenheit())->toEqualWithDelta(77.0, 0.0001)
        ->and($reading->kelvin())->toEqualWithDelta(298.15, 0.0001)
        ->and($reading->dewPoint())->toEqualWithDelta(13.85, 0.01)
        ->and((new AHTx0Reading(100.0, 20.0))->dewPoint())->toEqualWithDelta(20.0, 0.0001);
});

it('decodes the 20-bit fields at their ends', function (): void {
    expect(AHTx0Reading::fromFrame("\x18\x00\x00\x00\x00\x00")->celsius)->toBe(-50.0)
        ->and(AHTx0Reading::fromFrame("\x18\x00\x00\x00\x00\x00")->relative_humidity)->toBe(0.0)
        ->and(AHTx0Reading::fromFrame("\x18\xFF\xFF\xFF\xFF\xFF")->relative_humidity)->toEqualWithDelta(100.0, 0.0001)
        ->and(AHTx0Reading::fromFrame("\x18\xFF\xFF\xFF\xFF\xFF")->celsius)->toEqualWithDelta(150.0, 0.001)
        ->and(AHTx0Reading::fromFrame("\x18\xFF\xFF\xFF\xFF\xFF")->status)->toEqual(AHTx0Status::fromByte(0x18));
});
