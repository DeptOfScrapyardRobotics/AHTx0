---
type: Runbook
title: Hardware smoke
description: The AHT30 on the Pi Zero 2 W, measured through a sketch in a bench app booted with the real providers.
tags: [hardware, smoke, raspberry-pi, i2c]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T10:00:00Z }
sources:
  - id: base
    resource: src/AHTx0.php
    title: AHTx0
---

# Rule

The Pest suite stays hardware-free. The chip is proven by a sketch in a scratch or bench app, never committed here.

# Bench

| Board | Bus | Driver |
|---|---|---|
| Raspberry Pi Zero 2 W (`pi0`) | I2C bus 1, 0x38 | `native` (`microscrap/scrapyard-linux`) |

`i2cdetect -y 1` shows `38`.

# The app

A Venusian app with `ScrapyardIOServiceProvider`, `ScrapyardLinuxServiceProvider` and `AHTx0ServiceProvider` registered, and `config/circuits/aht30.php` naming `native`, device 1, slave `0x38`. A sketch:

1. `app('circuit')->conjure('aht30')`, timed: booted, status `0x18`.
2. Five `measure()` calls, timed, with °C, %RH, °F and dew point.
3. `trigger()`, then `collect()` every 2 ms until it returns: the busy count and the time to ready.

Expected numbers: [measuring live reference](/measuring.md#live-reference).

# Related

* [measuring](/measuring.md)
