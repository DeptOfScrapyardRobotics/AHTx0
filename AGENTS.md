# Agent guidelines — dept-of-scrapyard-robotics/ahtx0

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport and adapter semantics belong to `scrapyard-io/framework`'s bundle, point there, do not restate them here.

## Where this package sits

`ext-chardev` / `ext-ftdi` → `microscrap/scrapyard-*` → `scrapyard-io/framework` (protocol managers, transports, transactions, the circuit catalog) → **`dept-of-scrapyard-robotics/ahtx0`** (sensor driver) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/ahtx0` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Sensors\AHTx0\` → `src/`.
- **Requires split components only**: `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework` or `venusian/framework`. `gpio/i2c` and the adapters are `suggest`.
- **One driver, three chips.** `AHTx0` holds the protocol; `AHT10`, `AHT20`, `AHT30` only name their `AHTx0Chip`, which says what differs: the initialize command, the frame length and the checksum.
- **Chip = `Bootable` + `Sensor`.** Boot: power-on wait, soft reset, status read; initialize only when the status says calibration is off.
- **Two conversations only**, each one checked transaction in `AHTx0Transport`: a command written on its own, and bytes read on their own. Never call the bus's own `write()` or `read()`.
- **A measurement is a trigger, then whole-frame reads until the busy bit clears.** `collect()` is that one read; `measure()` polls it. A frame read after the busy bit clears carries the result (proven on the AHT30: a status read before it does not consume it).
- **Factories are the config shape.** `ConjuresAHTx0::i2c()` parameters are exactly a `circuits.aht*.configs.*` entry's keys. A new config key = a new factory parameter, and the reverse.
- **Registers on three levels.** The status byte is the `readonly` `AHTx0Status` breakout with named fields; `fromByte()` then `toByte()` gives the byte back, and a test proves it. Command arguments live on `AHTx0Command`; timings on `AHTx0Timing`.
- **Config** merges under `circuits.aht10`, `circuits.aht20`, `circuits.aht30`; publish tag `ahtx0-config` → `config/circuits/aht*.php`. Package defaults are `driver => 'none'`.
- **Exceptions** descend from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.
- Enums FULLY UPPERCASE cases. No class constants. `is_null($x)` over `$x === null`.

## Verification

```bash
vendor/bin/pest            # FakeAHTChip; no hardware
```

Run it as `.okf/runbooks/testing.md` describes, under NTS and ZTS PHP before every commit; CI runs it on Ubuntu and macOS, PHP 8.4 to 8.6, NTS and ZTS. Suites stay hardware-free; `.okf/runbooks/hardware-smoke.md` has the live check.

Hardware truth: an AHT30 at `0x38` on a Raspberry Pi Zero 2 W's I2C bus 1. A reading is proven only by that chip.
