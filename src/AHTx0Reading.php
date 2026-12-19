<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Breakouts\AHTx0Status;

/** One measurement: relative humidity in percent and temperature in °C, with the status byte it came with. */
final readonly class AHTx0Reading
{
    public function __construct(
        public float $relative_humidity,
        public float $celsius,
        public AHTx0Status $status = new AHTx0Status(calibrated: true),
    ) {}

    /**
     * Decodes a measurement frame: status, then 20 bits of humidity and 20 bits of temperature across five bytes.
     * Humidity is S / 2^20 × 100 %; temperature is S / 2^20 × 200 − 50 °C.
     */
    public static function fromFrame(string $frame): self
    {
        $bytes = array_values(unpack('C*', $frame));
        $humidity = $bytes[1] << 12 | $bytes[2] << 4 | $bytes[3] >> 4;
        $temperature = ($bytes[3] & 0x0F) << 16 | $bytes[4] << 8 | $bytes[5];

        return new self(
            $humidity / 1_048_576 * 100,
            $temperature / 1_048_576 * 200 - 50,
            AHTx0Status::fromByte($bytes[0]),
        );
    }

    public function fahrenheit(): float
    {
        return $this->celsius * 9 / 5 + 32;
    }

    public function kelvin(): float
    {
        return $this->celsius + 273.15;
    }

    /** The temperature, in °C, at which this air would start to condense: the Magnus formula with Sonntag's constants. */
    public function dewPoint(): float
    {
        $b = 17.62;
        $c = 243.12;
        $gamma = log(max($this->relative_humidity, 0.01) / 100) + $b * $this->celsius / ($c + $this->celsius);

        return $c * $gamma / ($b - $gamma);
    }
}
