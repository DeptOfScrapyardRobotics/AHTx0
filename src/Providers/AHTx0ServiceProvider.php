<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Providers;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Chip;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * Each chip's wiring config lives under the circuits tree: config('circuits.aht30'), published to
 * config/circuits/aht30.php, which the config loader keys the same way.
 */
class AHTx0ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach (AHTx0Chip::cases() as $chip) {
            $this->mergeConfigFrom(dirname(__DIR__, 2)."/config/{$chip->value}.php", "circuits.{$chip->value}");
        }
    }

    public function boot(): void
    {
        $this->publishes(array_combine(
            array_map(fn (AHTx0Chip $chip): string => dirname(__DIR__, 2)."/config/{$chip->value}.php", AHTx0Chip::cases()),
            array_map(fn (AHTx0Chip $chip): string => $this->app->configPath("circuits/{$chip->value}.php"), AHTx0Chip::cases()),
        ), 'ahtx0-config');

        // With the GPIO catalog installed, each chip is conjurable by slug: app('circuit')->conjure('aht30').
        if ($this->app->isBound('circuit')) {
            foreach (AHTx0Chip::cases() as $chip) {
                $this->app->make('circuit')->addCircuit($chip->value, $chip->class());
            }
        }
    }
}
