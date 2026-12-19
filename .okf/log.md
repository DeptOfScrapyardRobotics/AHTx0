# dept-of-scrapyard-robotics/ahtx0 Update Log

## 2026-12-19
* **Version**: 0.12.0 with the scrapyard-io 0.12 ecosystem: `version` 0.12.0, `dev-main` → `0.12.x-dev`; `gpio/*`, `venusian-voyager/*` and the `microscrap/*` suggestions `^0.12.0`; PHP `~8.4.27||^8.5.12`, the framework's floor; Pest v5, since Pest 4 does not install on PHP 8.6. The rebuild logged below as 0.11.5 was never tagged: 0.12.0 is its first release. CI is new: Ubuntu 24.04 and macOS 15, PHP 8.4, 8.5 and 8.6, NTS and ZTS. [testing](/runbooks/testing.md): the suite installs from Packagist, with no path repository. No API change.
* **Verified**: 34 passed on PHP 8.4, 8.5 and 8.6, each NTS and ZTS, on macOS, and on Ubuntu 24.04 with PHP 8.4 NTS, 8.4 ZTS and 8.5 ZTS, on `gpio/*` 0.12.1, `venusian-voyager/*` 0.12.0 and Pest 5.4.0 from Packagist. No bench was run on 0.12.

## 2026-12-15
* **Update**: 0.11.5 rebuild on `gpio/*` ^0.11.5. One `AHTx0` driver; `AHT10`, `AHT20`, `AHT30` name an `AHTx0Chip`. Commands and reads are checked transactions; the status byte is the `AHTx0Status` breakout; `measure()`, `trigger()` and `collect()`; CRC-8 checked on the AHT20 and AHT30. [overview](/overview.md), [measuring](/measuring.md), [wiring config](/wiring-config.md), both runbooks.
* **Correction**: 0.7 skipped the status poll on the AHT30, saying a status read consumes its sample. On the AHT30 at the bench a status read and then a frame read return the same, CRC-valid result; the poll is back, done by reading the whole frame.
* **Correction**: 0.7 read a fixed 100 ms after every trigger. The AHT30 is ready in 37 ms; `measure()` polls every 10 ms instead.
* **Removal**: `Circuit::profile()`, `ahtx0:make-profile`, the `ahtx0-smoke` sketch, the 0.7 unit enums and the `waveforms` and `fabricate` requirements, none of which exist in 0.11.
* **Verified**: 34 passed on PHP 8.4 NTS, 8.4 ZTS and 8.5. Live on the Pi Zero's AHT30.

## 2026-08-11
* **Creation**: 0.7 bundle.
