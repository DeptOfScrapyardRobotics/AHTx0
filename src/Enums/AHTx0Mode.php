<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Enums;

/** Status bits 6:5: how the chip is measuring. The AHT30 datasheet names them; the AHT20's leaves them reserved at 0. */
enum AHTx0Mode: int
{
    /** Measures once per trigger, then sleeps: what this package uses. */
    case NORMAL = 0b00;

    /** Measures over and over on its own. */
    case CYCLE = 0b01;

    /** Takes register commands; the datasheet writes it 1x, so both 0b10 and 0b11 read as this. */
    case COMMAND = 0b10;

    public static function fromBits(int $bits): self
    {
        return ($bits & 0b10) === 0b10 ? self::COMMAND : self::from($bits & 0b01);
    }
}
