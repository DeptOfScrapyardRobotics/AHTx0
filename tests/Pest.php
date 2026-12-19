<?php

/*
| Proven against FakeAHTChip, which answers as the AHT30 on the Pi Zero did:
| status byte first, busy after a trigger, a CRC-8 on every frame. Nothing here
| touches a bus.
*/

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0Transport;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Tests\Support\FakeAHTChip;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Tests\Support\FakeI2CConnectionDriver;
use GeneralPurposeIO\I2C\I2CConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up: config, the circuit catalog, and the I2C manager with a 'fake' driver.
 *
 * @return array{i2c: FakeI2CConnectionDriver, app: ConfigPathVessel}
 */
function fakeBench(array $config = []): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = ['i2c' => new FakeI2CConnectionDriver, 'app' => $app];
    $app->registerInstance('gpio.i2c', (new I2CConnectionManager($app))->extend('fake', fn () => $bench['i2c']));

    return $bench;
}

/** A sensor of the given class over a FakeAHTChip set up by $setup, booted unless told not to. */
function sensor(string $class, ?Closure $setup = null, bool $boot = true): array
{
    $chip = new FakeAHTChip;
    $setup?->__invoke($chip);

    return [new $class(new AHTx0Transport($chip), $boot), $chip];
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);
