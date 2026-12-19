<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0\Tests\Support;

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0;
use GeneralPurposeIO\I2C\I2CTransport;

/**
 * An AHT on the bus, as the AHT30 on the Pi Zero answers: every read starts with the status byte, busy (bit 7) for
 * $busy_reads reads after a trigger or a reset, calibrated (bit 3) once initialized, and the measurement frame after
 * it with its CRC-8. The frame defaults to one that AHT30 sent: 48.52 %RH, 25.84 °C.
 */
final class FakeAHTChip extends I2CTransport
{
    /** @var list<string> each write, as hex */
    public array $writes = [];

    /** @var list<int> each read's length */
    public array $reads = [];

    public int $busy_reads = 2;

    public bool $calibrated = true;

    public bool $calibrates = true;

    public bool $present = true;

    public bool $corrupt_crc = false;

    /** @var list<int> opcodes it does not acknowledge */
    public array $refuses = [];

    public string $data = "\x7C\x37\xC6\x11\x2F";

    private int $busy_left = 0;

    public function __construct(int $address = 0x38)
    {
        parent::__construct($address);
    }

    public function handle(): string
    {
        return 'fake';
    }

    public function probe(): bool
    {
        return $this->present;
    }

    public function read(int $len): array|false
    {
        $this->reads[] = $len;

        if (! $this->present) {
            return false;
        }

        $busy = $this->busy_left > 0;
        $this->busy_left = max(0, $this->busy_left - 1);
        $frame = chr(($busy ? 0x80 : 0) | 0x10 | ($this->calibrated ? 0x08 : 0)).$this->data;
        $frame .= chr(AHTx0::crc8($frame) ^ ($this->corrupt_crc ? 0xFF : 0));

        return array_values(unpack('C*', substr($frame, 0, $len)));
    }

    public function write(array|string $data): int
    {
        $bytes = is_array($data) ? pack('C*', ...$data) : $data;

        if (! $this->present || in_array(ord($bytes[0]), $this->refuses, true)) {
            return -1;
        }

        $this->writes[] = bin2hex($bytes);

        match (ord($bytes[0])) {
            0xAC, 0xBA => $this->busy_left = $this->busy_reads,
            0xBE, 0xE1 => $this->calibrated = $this->calibrates,
            default => null,
        };

        return strlen($bytes);
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        return false;
    }

    public function bulkWrite(array|string $messages): array|false
    {
        return false;
    }

    protected function release(): void {}
}
