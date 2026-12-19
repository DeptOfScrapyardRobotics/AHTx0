<?php

use DeptOfScrapyardRobotics\Sensors\AHTx0\AHTx0;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Breakouts\AHTx0Status;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Command;
use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0Mode;

it('reads each status byte the chips report into named fields, and back', function (int $byte, bool $busy, AHTx0Mode $mode, bool $memory, bool $calibrated, bool $beyond): void {
    $status = AHTx0Status::fromByte($byte);

    expect($status->busy)->toBe($busy)
        ->and($status->mode)->toBe($mode)
        ->and($status->memory_intact)->toBe($memory)
        ->and($status->calibrated)->toBe($calibrated)
        ->and($status->beyond_threshold)->toBe($beyond)
        ->and($status->toByte())->toBe($byte);
})->with([
    'idle and calibrated' => [0x18, false, AHTx0Mode::NORMAL, true, true, false],
    'measuring' => [0x98, true, AHTx0Mode::NORMAL, true, true, false],
    'just reset' => [0x80, true, AHTx0Mode::NORMAL, false, false, false],
    'not calibrated' => [0x10, false, AHTx0Mode::NORMAL, true, false, false],
    'cycle mode' => [0x38, false, AHTx0Mode::CYCLE, true, true, false],
    'command mode' => [0x58, false, AHTx0Mode::COMMAND, true, true, false],
    'over the comparator threshold' => [0x1C, false, AHTx0Mode::NORMAL, true, true, true],
]);

it('reads mode bits 11 as command mode, as the datasheet writes 1x', function (): void {
    expect(AHTx0Status::fromByte(0x78)->mode)->toBe(AHTx0Mode::COMMAND)
        ->and(AHTx0Status::fromByte(0x78)->toByte())->toBe(0x58);
});

it('puts each command on the wire with its arguments', function (AHTx0Command $command, string $hex): void {
    expect(bin2hex($command->bytes()))->toBe($hex);
})->with([
    [AHTx0Command::TRIGGER, 'ac3300'],
    [AHTx0Command::SOFT_RESET, 'ba'],
    [AHTx0Command::INITIALIZE, 'be0800'],
    [AHTx0Command::AHT10_INITIALIZE, 'e10800'],
]);

it('checks a frame the way the AHT30 on the Pi Zero signed it', function (): void {
    expect(AHTx0::crc8("\x18\x7C\x37\xC6\x11\x2F"))->toBe(0x3B)
        ->and(AHTx0::crc8("\x18\x7C\x3A\x36\x13\x51"))->toBe(0x76);
});
