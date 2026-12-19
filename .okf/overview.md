---
type: Module
title: Package
description: AHTx0 temperature and humidity driver for scrapyard-io/framework 0.12 — identity, requires, classes, chips, errors.
resource: src/
tags: [overview, sensor, i2c, aht10, aht20, aht30]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-19T17:30:00Z }
sources:
  - id: base
    resource: src/AHTx0.php
    title: AHTx0
  - id: chip
    resource: src/Enums/AHTx0Chip.php
    title: AHTx0Chip
  - id: exception
    resource: src/AHTx0Exception.php
    title: AHTx0Exception
---

# Identity

`dept-of-scrapyard-robotics/ahtx0` 0.12.0, namespace `DeptOfScrapyardRobotics\Sensors\AHTx0\`. Requires `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts` ^0.12.0 and `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel` ^0.12.0.

# Classes

| Class | Role |
|---|---|
| `AHTx0` | abstract `Bootable` + `Sensor`: boot, `measure()`, `trigger()`, `collect()`, `status()`, `reset()`, `crc8()`[^base] |
| `AHT10`, `AHT20`, `AHT30` | name their `AHTx0Chip` |
| `AHTx0Chip` | catalog slug, class, initialize command, frame length, checksum[^chip] |
| `AHTx0Command` | `TRIGGER`, `SOFT_RESET`, `INITIALIZE`, `AHT10_INITIALIZE`, with their argument bytes |
| `AHTx0Status` | the status byte as named fields |
| `AHTx0Reading` | `relative_humidity`, `celsius`, `status`; `fahrenheit()`, `kelvin()`, `dewPoint()` |
| `AHTx0Transport` | a command or a read as one checked transaction |
| `AHTx0Timing` | power-on, reset, poll and limit times |

# The three chips

| | AHT10 | AHT20 | AHT30 |
|---|---|---|---|
| Initialize | `0xE1 08 00` | `0xBE 08 00` | `0xBE 08 00`; NACKs `0xE1` |
| Frame | 6 bytes | 7, CRC-8 | 7, CRC-8 |
| Address | 0x38 / 0x39 | 0x38 | 0x38 |

# Errors

`AHTx0Exception` (→ `CircuitException`)[^exception]: `notConnected`, `refused` (a command not acknowledged or a read not answered), `busCannotSend`, `stillBusy`, `notCalibrated`, `checksumMismatch`.

# Related

* [measuring](/measuring.md) · [wiring config](/wiring-config.md)

[^base]: AHTx0
[^chip]: AHTx0Chip
[^exception]: AHTx0Exception
