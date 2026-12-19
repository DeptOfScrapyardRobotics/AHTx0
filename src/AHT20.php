<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Chip;

/** The AHT20: initialized with 0xBE, seven-byte frames ending in a CRC-8, at 0x38. */
class AHT20 extends AHTx0
{
    public function chip(): AHTx0Chip
    {
        return AHTx0Chip::AHT20;
    }
}
