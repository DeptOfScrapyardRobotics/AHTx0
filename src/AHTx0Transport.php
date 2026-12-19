<?php

namespace DeptOfScrapyardRobotics\Sensors\AHTx0;

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Command;
use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;

/**
 * The chip's two conversations: a command written on its own, and bytes read on their own. Each is one checked
 * transaction; the chip has no registers, so there is never a write before a read.
 */
class AHTx0Transport
{
    public function __construct(
        protected readonly I2CTransport $bus,
    ) {}

    public function bus(): I2CTransport
    {
        return $this->bus;
    }

    /** @throws AHTx0Exception when the chip does not acknowledge it */
    public function command(AHTx0Command $command): void
    {
        $this->run((new Transaction)->write($command->bytes()), "command {$command->name}");
    }

    /** @throws AHTx0Exception when the chip does not answer */
    public function read(int $length): string
    {
        return $this->run((new Transaction)->read($length), "read of {$length} bytes")->reads[0];
    }

    /** The bus connection belongs to its driver and stays open. */
    public function close(): void {}

    private function run(Transaction $transaction, string $what): TransactionOutcome
    {
        try {
            $outcome = TransactionRunner::run($this->bus, $transaction);
        } catch (GPIOLevelException $refusal) {
            throw AHTx0Exception::busCannotSend($this->bus::class, $refusal);
        }

        return $outcome->completed ? $outcome : throw AHTx0Exception::refused($what);
    }
}
