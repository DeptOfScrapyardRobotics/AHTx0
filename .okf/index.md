---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/ahtx0

AHT10, AHT20 and AHT30 temperature and humidity driver for `scrapyard-io/framework` 0.12. I2C, conjured from config, every command and read one checked transaction, every AHT20 and AHT30 frame checked by its CRC-8.

Read this index first, open only concepts task needs. Every concept `status: draft` until human verifies.

# Concepts

* [Package](overview.md) - identity, requires, classes, the three chips, errors.
* [Measuring](measuring.md) - boot, the status byte, measure(), trigger() and collect(), the frame and its checksum, live timings.
* [Wiring config](wiring-config.md) - circuits.aht* keys, the i2c() factory, provider merge, publish tag.

# Runbooks

* [Testing](runbooks/testing.md) - the suite from Packagist on PHP 8.4 to 8.6, NTS and ZTS, and the CI workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - the AHT30 on the Pi Zero, through a sketch in a bench app.

# Log

* [log.md](log.md)
