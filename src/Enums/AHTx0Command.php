<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Enums;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Breakouts\AHTx0Status;

/** The commands the chips take. Each is its opcode and the argument bytes that always follow it. */
enum AHTx0Command: int
{
    /** Starts one measurement; the result is ready when the status byte's busy bit clears. */
    case TRIGGER = 0xAC;

    /** Restarts the chip without cycling its power. It is ready again after AHTx0Timing::SOFT_RESET. */
    case SOFT_RESET = 0xBA;

    /** The AHT20 and AHT30's initialize command: turns calibration on. The AHT30 refuses AHT10_INITIALIZE. */
    case INITIALIZE = 0xBE;

    /** The AHT10's initialize command. */
    case AHT10_INITIALIZE = 0xE1;

    /** @return list<int> */
    public function arguments(): array
    {
        return match ($this) {
            self::TRIGGER => [0x33, 0x00],
            self::SOFT_RESET => [],
            self::INITIALIZE, self::AHT10_INITIALIZE => [(new AHTx0Status(calibrated: true))->toByte(), 0x00],
        };
    }

    /** The opcode and its arguments, as they go on the wire. */
    public function bytes(): string
    {
        return pack('C*', $this->value, ...$this->arguments());
    }
}
