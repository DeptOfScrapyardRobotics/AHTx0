# ahtx0

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/ahtx0.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/ahtx0)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/ahtx0.svg)](LICENSE)

Read AHT10, AHT20 and AHT30 temperature and humidity sensors from PHP over I2C, using the ScrapyardIO GPIO framework.

Describe the wiring in a config file, ask the circuit catalog for the sensor, and call `measure()`. Every reading is checked: the chip has to acknowledge each command, and on the AHT20 and AHT30 each frame has to pass its CRC-8.

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/i2c`, `gpio/integrated-circuits`)
- An adapter for your hardware:
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H

## Installation

```bash
composer require dept-of-scrapyard-robotics/ahtx0
php computer vendor:publish --tag=ahtx0-config
```

The service provider is discovered automatically. It merges a wiring config for each chip under `circuits.aht10`, `circuits.aht20` and `circuits.aht30`, and registers the three with the circuit catalog. Publishing writes `config/circuits/aht10.php`, `aht20.php` and `aht30.php`, each with `driver => 'none'` until you fill in your bench.

## Quick start

An AHT30 on a Raspberry Pi's I2C bus 1:

```php
// config/circuits/aht30.php
return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => [
            'driver' => 'native',
            'device' => 1,
            'slave' => 0x38,
        ],
    ],
];
```

```php
$aht = app('circuit')->conjure('aht30');   // connected, reset and calibrated

$reading = $aht->measure();
$reading->celsius;              // 25.2
$reading->relative_humidity;    // 47.5
$reading->fahrenheit();         // 77.36
$reading->dewPoint();           // 13.2, in °C
```

`measure()` blocks until the chip is done. On the AHT30 that is about 42 ms; the datasheets allow 80 ms.

## In an event loop

`trigger()` starts a measurement and returns at once. `collect()` reads the chip once: it returns the reading when the chip is done, and `null` while it is still busy.

```php
$aht->trigger();

$loop->every(0.01, function () use ($aht, $loop): void {
    if (! is_null($reading = $aht->collect())) {
        $loop->forget('aht30');
        // use $reading
    }
}, 'aht30');
```

## The chips

| | AHT10 | AHT20 | AHT30 |
|---|---|---|---|
| Catalog slug | `aht10` | `aht20` | `aht30` |
| Address | `0x38`, or `0x39` with ADR high | `0x38` | `0x38` |
| Initialize command | `0xE1 0x08 0x00` | `0xBE 0x08 0x00` | `0xBE 0x08 0x00` |
| Frame | 6 bytes | 7 bytes, CRC-8 | 7 bytes, CRC-8 |

Booting waits 20 ms for power, sends a soft reset, and reads the status byte. It sends the initialize command only when the status byte says calibration is off, as the AHT20 datasheet asks. A chip that will not calibrate fails the boot.

`status()` reads the status byte as an `AHTx0Status`: `busy`, `mode`, `calibrated`, and on the AHT30 `memory_intact` and `beyond_threshold`.

## Errors

Everything throws `AHTx0Exception`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`:

- a command the chip does not acknowledge, or a read it does not answer: check its power, wiring and address
- a frame whose CRC-8 does not match
- a chip still busy after twice its datasheet time
- a chip that will not turn calibration on

## Upgrading from 0.7

| 0.7 | 0.12 |
|---|---|
| `AHT30::i2c($device, $adapter, $slave)`, `Circuit::profile()` | `conjure('aht30')`, or `i2c($driver, $device, $slave)` |
| `temperature()`, `humidity()`, `measureTemp()`, `measureHumidity()` | `measure()`, which returns both at once |
| `TemperatureUnit`, `HumidityUnit` | `fahrenheit()`, `kelvin()`, `dewPoint()` on the reading |
| `$calibrate` | calibration is turned on when the chip reports it off |
| `ahtx0:make-profile`, the `ahtx0-smoke` sketch | the published configs |

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against a fake AHT chip that answers as the AHT30 on our bench does, so it needs no hardware.

## Security

See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
