<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use Throwable;

class AHTx0Exception extends CircuitException
{
    public static function notConnected(string $driver, string|int $device): static
    {
        return new static("AHTx0 could not get an I2C connection from driver [{$driver}] on device [{$device}].");
    }

    public static function refused(string $what): static
    {
        return new static("AHTx0 {$what}: the bus did not take it. Check the sensor's power, wiring and address.");
    }

    public static function busCannotSend(string $bus, Throwable $previous): static
    {
        return new static("AHTx0 cannot talk on its bus [{$bus}]: {$previous->getMessage()}", previous: $previous);
    }

    public static function stillBusy(string $what, int $microseconds): static
    {
        return new static(sprintf('AHTx0 %s: the chip was still busy after %d ms.', $what, intdiv($microseconds, 1000)));
    }

    public static function notCalibrated(int $status): static
    {
        return new static(sprintf('AHTx0 did not turn calibration on: its status byte reads 0x%02X.', $status));
    }

    public static function checksumMismatch(int $expected, int $received): static
    {
        return new static(sprintf('AHTx0 measurement failed its CRC: computed 0x%02X, the chip sent 0x%02X.', $expected, $received));
    }
}
