<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Enums;

/** How long the chips take, from the datasheets and Adafruit's AHTX0 library. */
enum AHTx0Timing
{
    /** After power is applied: Adafruit waits this before its first command. */
    case POWER_ON;

    /** After SOFT_RESET. */
    case SOFT_RESET;

    /** Between two status reads while the chip is busy. */
    case POLL;

    /** A measurement takes 80 ms by the datasheets; one still busy after twice that is refused. */
    case MEASUREMENT_LIMIT;

    /** Calibrating after INITIALIZE, or settling after SOFT_RESET. */
    case CALIBRATION_LIMIT;

    public function microseconds(): int
    {
        return match ($this) {
            self::POWER_ON, self::SOFT_RESET => 20_000,
            self::POLL => 10_000,
            self::MEASUREMENT_LIMIT => 160_000,
            self::CALIBRATION_LIMIT => 300_000,
        };
    }
}
