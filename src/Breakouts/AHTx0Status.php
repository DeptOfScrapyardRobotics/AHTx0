<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Breakouts;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Mode;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/**
 * The status byte, the first byte of every read. Bit 7 busy, 6:5 mode, 4 the AHT30's OTP check, 3 calibration on,
 * 2 the AHT30's comparator interrupt; 1:0 reserved. A ready, calibrated chip reads 0x18.
 */
readonly class AHTx0Status extends DataRegister
{
    public function __construct(
        public bool $busy = false,
        public AHTx0Mode $mode = AHTx0Mode::NORMAL,
        public bool $memory_intact = false,
        public bool $calibrated = false,
        public bool $beyond_threshold = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('%b%02b%b%b%b00', $this->busy, $this->mode->value, $this->memory_intact, $this->calibrated, $this->beyond_threshold);
    }

    public static function fromByte(int $byte): static
    {
        return new static(
            busy: ($byte >> 7 & 1) === 1,
            mode: AHTx0Mode::fromBits($byte >> 5 & 0b11),
            memory_intact: ($byte >> 4 & 1) === 1,
            calibrated: ($byte >> 3 & 1) === 1,
            beyond_threshold: ($byte >> 2 & 1) === 1,
        );
    }

    public static function none(): static
    {
        return new static;
    }
}
