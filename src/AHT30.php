<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Chip;

/** The AHT30: the AHT20 protocol, at 0x38. It refuses the AHT10 initialize command and calibrates at the factory. */
class AHT30 extends AHTx0
{
    public function chip(): AHTx0Chip
    {
        return AHTx0Chip::AHT30;
    }
}
