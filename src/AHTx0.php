<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Breakouts\AHTx0Status;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Concerns\ConjuresAHTx0;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Chip;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Command;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Timing;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use GeneralPurposeIO\IntegratedCircuits\Bootable;

/**
 * An Aosong temperature and humidity sensor on I2C. measure() blocks for one reading, about 40 ms on an AHT30;
 * trigger() and collect() split it, so an event loop can start a measurement and pick it up on a later turn.
 */
abstract class AHTx0 extends Bootable implements Sensor
{
    use ConjuresAHTx0;

    public function __construct(
        protected readonly AHTx0Transport $transport,
        bool $boot_now = false,
    ) {
        parent::__construct($boot_now);
    }

    abstract public function chip(): AHTx0Chip;

    public function transport(): AHTx0Transport
    {
        return $this->transport;
    }

    /**
     * One reading, triggered now and read once the chip is done.
     *
     * @throws AHTx0Exception when the chip does not answer, is busy past the limit, or fails its checksum
     */
    public function measure(): AHTx0Reading
    {
        $this->trigger();
        $started = hrtime(true);

        do {
            usleep(AHTx0Timing::POLL->microseconds());

            if (! is_null($reading = $this->collect())) {
                return $reading;
            }
        } while (hrtime(true) - $started < AHTx0Timing::MEASUREMENT_LIMIT->microseconds() * 1000);

        throw AHTx0Exception::stillBusy('measurement', AHTx0Timing::MEASUREMENT_LIMIT->microseconds());
    }

    /** Starts a measurement and returns at once. */
    public function trigger(): void
    {
        $this->transport->command(AHTx0Command::TRIGGER);
    }

    /**
     * The measurement trigger() started, or null while the chip is still busy. Each call is one read of the whole
     * frame, so it is also the busy check.
     *
     * @throws AHTx0Exception when the chip does not answer or the frame fails its checksum
     */
    public function collect(): ?AHTx0Reading
    {
        $frame = $this->transport->read($this->chip()->frameLength());

        if (AHTx0Status::fromByte(ord($frame[0]))->busy) {
            return null;
        }

        if ($this->chip()->checksummed() && ($expected = self::crc8(substr($frame, 0, 6))) !== ord($frame[6])) {
            throw AHTx0Exception::checksumMismatch($expected, ord($frame[6]));
        }

        return AHTx0Reading::fromFrame($frame);
    }

    public function status(): AHTx0Status
    {
        return AHTx0Status::fromByte(ord($this->transport->read(1)));
    }

    /**
     * Restarts the chip and waits until it is idle again.
     *
     * @throws AHTx0Exception when it does not acknowledge, or stays busy
     */
    public function reset(): AHTx0Status
    {
        $this->transport->command(AHTx0Command::SOFT_RESET);
        usleep(AHTx0Timing::SOFT_RESET->microseconds());

        return $this->idle('soft reset');
    }

    /** The bus connection belongs to its driver and stays open. */
    public function close(): void
    {
        $this->transport->close();
    }

    /**
     * CRC-8 as the datasheets give it: polynomial x^8 + x^5 + x^4 + 1 (0x31), starting from 0xFF.
     */
    public static function crc8(string $bytes): int
    {
        $crc = 0xFF;

        foreach (unpack('C*', $bytes) as $byte) {
            $crc ^= $byte;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = $crc & 0x80 ? ($crc << 1 ^ 0x31) & 0xFF : $crc << 1 & 0xFF;
            }
        }

        return $crc;
    }

    /**
     * Power-on settle, a soft reset, then calibration: turned on only when the status byte says it is off, as the
     * AHT20 datasheet asks.
     *
     * @throws AHTx0Exception when the chip is missing, stays busy, or will not calibrate
     */
    protected function _boot(): void
    {
        usleep(AHTx0Timing::POWER_ON->microseconds());

        if ($this->reset()->calibrated) {
            return;
        }

        $this->transport->command($this->chip()->initialize());
        $status = $this->idle('calibration');

        if (! $status->calibrated) {
            throw AHTx0Exception::notCalibrated($status->toByte());
        }
    }

    /** The status once its busy bit clears. */
    private function idle(string $what): AHTx0Status
    {
        $started = hrtime(true);

        while (($status = $this->status())->busy) {
            if (hrtime(true) - $started >= AHTx0Timing::CALIBRATION_LIMIT->microseconds() * 1000) {
                throw AHTx0Exception::stillBusy($what, AHTx0Timing::CALIBRATION_LIMIT->microseconds());
            }

            usleep(AHTx0Timing::POLL->microseconds());
        }

        return $status;
    }
}
