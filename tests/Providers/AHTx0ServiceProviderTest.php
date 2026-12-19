<?php

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT10;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT20;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT30;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Providers\AHTx0ServiceProvider;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Tests\Support\ConfigPathVessel;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('registers each chip\'s wiring config under the circuits tree, keeping what the app set', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository(['circuits' => ['aht30' => ['default_config' => 'bench']]]));

    (new AHTx0ServiceProvider($app))->register();
    $config = $app->make('config');

    expect($config->get('circuits.aht30.default_config'))->toBe('bench')
        ->and($config->get('circuits.aht20.configs.i2c'))->toBe(['driver' => 'none', 'device' => '', 'slave' => 0x38])
        ->and($config->get('circuits.aht10.configs.i2c.slave'))->toBe(0x38);
});

it('publishes the three configs into config/circuits under the ahtx0-config tag', function (): void {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', new Repository);

    $provider = new AHTx0ServiceProvider($app);
    $provider->register();
    $provider->boot();

    $root = dirname(__DIR__, 2).'/config';

    expect(ServiceProvider::pathsToPublish(AHTx0ServiceProvider::class, 'ahtx0-config'))->toBe([
        "{$root}/aht10.php" => '/app/config/circuits/aht10.php',
        "{$root}/aht20.php" => '/app/config/circuits/aht20.php',
        "{$root}/aht30.php" => '/app/config/circuits/aht30.php',
    ]);
});

it('adds the three chips to the circuit catalog when one is bound, and boots without one', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);
    $app->registerInstance('circuit', $catalog = new CircuitRegistry);
    $bare = new ConfigPathVessel;
    $bare->registerInstance('config', new Repository);

    foreach ([$app, $bare] as $vessel) {
        $provider = new AHTx0ServiceProvider($vessel);
        $provider->register();
        $provider->boot();
    }

    expect($catalog->listCircuits())->toBe(['aht10' => AHT10::class, 'aht20' => AHT20::class, 'aht30' => AHT30::class])
        ->and($bare->isBound('circuit'))->toBeFalse();
});
