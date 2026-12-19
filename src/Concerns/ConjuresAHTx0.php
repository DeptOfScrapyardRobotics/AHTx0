<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Concerns;

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0Exception;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0Transport;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0I2CAddress;
use Voyager\Vessel\ControlPanel;

/**
 * The i2c() factory the circuit catalog calls. Its parameters are the keys of a config/circuits/aht30.php entry (or
 * aht10, aht20), so app('circuit')->conjure('aht30') builds a booted sensor from the app's config alone. A bus that is
 * not connected yet is connected here; one the app already connected is shared as it is.
 */
trait ConjuresAHTx0
{
    public static function i2c(
        string $driver,
        string|int $device,
        int $slave = AHTx0I2CAddress::ADR_GROUNDED->value,
        bool $boot_now = true,
    ): static {
        $bus = ControlPanel::getInstance()->make('gpio.i2c')->driver($driver);
        $i2c = $bus->device($device, $slave) ?? $bus->connectTo($device)->register()->device($device, $slave);

        if (is_null($i2c)) {
            throw AHTx0Exception::notConnected($driver, $device);
        }

        return new static(new AHTx0Transport($i2c), $boot_now);
    }
}
