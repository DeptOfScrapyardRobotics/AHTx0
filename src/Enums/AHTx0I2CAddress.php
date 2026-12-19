<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Enums;

/** The AHT20 and AHT30 always answer at 0x38. The AHT10 answers at 0x39 when its ADR pin is tied high. */
enum AHTx0I2CAddress: int
{
    case ADR_GROUNDED = 0x38;
    case ADR_ENERGIZED = 0x39;
}
