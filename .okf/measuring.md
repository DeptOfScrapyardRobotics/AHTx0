---
type: Module
title: Measuring
description: Boot, the status byte, measure(), trigger() and collect(), the frame and its checksum, live timings.
resource: src/AHTx0.php
tags: [measuring, status, crc, timing]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T10:00:00Z }
sources:
  - id: base
    resource: src/AHTx0.php
    title: AHTx0
  - id: status
    resource: src/Breakouts/AHTx0Status.php
    title: AHTx0Status
  - id: reading
    resource: src/AHTx0Reading.php
    title: AHTx0Reading
---

# Boot

Wait `POWER_ON` (20 ms, Adafruit's), send `SOFT_RESET` (`0xBA`), wait 20 ms, read the status until not busy. When `calibrated` is off, send the chip's initialize command and read the status again; still off → `notCalibrated`.[^base]

# Status byte

First byte of every read. Bit 7 `busy`, 6:5 `mode` (`NORMAL`, `CYCLE`, `COMMAND`; the datasheet's `1x` reads as `COMMAND`), 4 `memory_intact` (AHT30's OTP CRC check), 3 `calibrated`, 2 `beyond_threshold` (AHT30's comparator). Ready and calibrated: `0x18`; measuring: `0x98`.[^status]

# A measurement

`trigger()` writes `AC 33 00`. `collect()` reads the whole frame once: busy → `null`; otherwise the CRC-8 (polynomial 0x31, initial 0xFF, over the first six bytes) is checked on the AHT20 and AHT30, and the frame decoded: humidity = S / 2^20 × 100 %, temperature = S / 2^20 × 200 − 50 °C.[^reading] `measure()` triggers, then calls `collect()` every 10 ms until it returns, giving up after 160 ms (twice the datasheet's 80 ms).

# Live reference

AHT30 on the Pi Zero 2 W, I2C bus 1 at 400 kHz, `scrapyard-linux` 0.11.5, 2026-12-15:

| | Time |
|---|---|
| `conjure()` with boot | 78 ms |
| `measure()` | 42 ms |
| trigger to a ready `collect()` | 37 ms |

Readings: 47.5 %RH, 25.2 °C. The chip's own frames passed their CRC.

# Related

* [overview](/overview.md)

[^base]: AHTx0
[^status]: AHTx0Status
[^reading]: AHTx0Reading
