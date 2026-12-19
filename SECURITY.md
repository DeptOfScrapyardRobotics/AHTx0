# Security Policy

## Supported versions

ahtx0 is pre-1.0. No 0.x release receives security fixes or advisories; fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, the adapter and hardware in use, and steps to
reproduce. Reports are read and weighed for the release line in development; before 1.0 there is
no response-time commitment.

## Security model

ahtx0 is plain PHP. It writes AHT commands and reads measurement frames through the I2C transport
`scrapyard-io/framework` hands it, and holds no native code of its own. What a PHP process may
touch is decided below it: the adapter (`microscrap/scrapyard-linux` over ext-chardev,
`microscrap/scrapyard-ftdi` over ext-ftdi) and the operating system's permissions on the I2C or USB
device. Grant those through device groups or udev rules scoped to the hardware, not by running PHP
as root.

- **Configuration is trusted input.** `conjure()` talks to whatever bus and address the
  `circuits.aht10`, `circuits.aht20` or `circuits.aht30` config names. Keep that config under the
  app's control: a wrong address sends AHT commands to another device.
- **Every transfer is checked.** A command the chip does not acknowledge, or a read it does not
  answer, throws instead of being ignored.
- **Readings are checked.** On the AHT20 and AHT30 a frame whose CRC-8 does not match throws; a
  chip still busy past twice its datasheet time throws.

A report is in scope when this package writes a command it was not asked to, returns a reading the
chip's frame does not hold, or returns a reading from a frame that failed its checksum. Weaknesses
in an adapter or extension belong to that package's own policy.
