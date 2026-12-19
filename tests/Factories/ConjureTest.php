<?php

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT30;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0Exception;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Providers\AHTx0ServiceProvider;

/** The config the provider merges, with the app's wiring over it, and the provider booted onto the bench's catalog. */
function conjureBench(array $circuits): array
{
    $bench = fakeBench(['circuits' => $circuits]);
    $provider = new AHTx0ServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

it('conjures a booted sensor from config, connecting the bus', function (): void {
    $bench = conjureBench(['aht30' => ['configs' => ['i2c' => ['driver' => 'fake', 'device' => 1]]]]);

    $aht = $bench['app']->make('circuit')->conjure('aht30');

    expect($aht)->toBeInstanceOf(AHT30::class)
        ->and($aht->hasBooted())->toBeTrue()
        ->and($bench['i2c']->opened)->toBe([1])
        ->and($bench['i2c']->slaves['1:56']->writes)->toBe(['ba'])
        ->and($aht->measure()->celsius)->toEqualWithDelta(25.84, 0.01);
});

it('shares a bus the app already connected', function (): void {
    $bench = conjureBench(['aht30' => ['configs' => ['i2c' => ['driver' => 'fake', 'device' => 1]]]]);
    $bench['app']->make('gpio.i2c')->driver('fake')->connectTo(1)->register();

    $bench['app']->make('circuit')->conjure('aht30');

    expect($bench['i2c']->opened)->toBe([1]);
});

it('takes an AHT10 at its other address', function (): void {
    $bench = conjureBench(['aht10' => ['configs' => ['i2c' => ['driver' => 'fake', 'device' => 1, 'slave' => 0x39]]]]);

    $bench['app']->make('circuit')->conjure('aht10');

    expect(array_keys($bench['i2c']->slaves))->toBe(['1:57']);
});

it('leaves a conjured sensor unbooted when the config says so', function (): void {
    $bench = conjureBench(['aht20' => ['configs' => ['i2c' => ['driver' => 'fake', 'device' => 1, 'boot_now' => false]]]]);

    $aht = $bench['app']->make('circuit')->conjure('aht20');

    expect($aht->hasBooted())->toBeFalse()
        ->and($bench['i2c']->slaves['1:56']->writes)->toBe([]);
});

it('fails boot when nothing answers at the address', function (): void {
    $bench = conjureBench(['aht30' => ['configs' => ['i2c' => ['driver' => 'fake', 'device' => 1, 'boot_now' => false]]]]);
    $aht = $bench['app']->make('circuit')->conjure('aht30');
    $bench['i2c']->slaves['1:56']->present = false;

    $aht->boot();
})->throws(AHTx0Exception::class, 'Check the sensor\'s power, wiring and address');
