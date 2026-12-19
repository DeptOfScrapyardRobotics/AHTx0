<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Chip;

/** The AHT10: initialized with 0xE1, six-byte frames with no checksum, at 0x38 or 0x39. */
class AHT10 extends AHTx0
{
    public function chip(): AHTx0Chip
    {
        return AHTx0Chip::AHT10;
    }
}
