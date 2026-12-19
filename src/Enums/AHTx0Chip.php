<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Enums;

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT10;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT20;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHT30;
use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0;

/** The three chips, by their circuit catalog slug, and where they differ. */
enum AHTx0Chip: string
{
    case AHT10 = 'aht10';
    case AHT20 = 'aht20';
    case AHT30 = 'aht30';

    /** @return class-string<AHTx0> */
    public function class(): string
    {
        return match ($this) {
            self::AHT10 => AHT10::class,
            self::AHT20 => AHT20::class,
            self::AHT30 => AHT30::class,
        };
    }

    public function initialize(): AHTx0Command
    {
        return $this === self::AHT10 ? AHTx0Command::AHT10_INITIALIZE : AHTx0Command::INITIALIZE;
    }

    /** Whether a measurement ends in a CRC-8 byte over the status and data bytes. */
    public function checksummed(): bool
    {
        return $this !== self::AHT10;
    }

    /** The bytes one measurement read takes: status, five data bytes, and the CRC where there is one. */
    public function frameLength(): int
    {
        return $this->checksummed() ? 7 : 6;
    }
}
