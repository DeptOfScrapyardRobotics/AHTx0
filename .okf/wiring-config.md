---
type: Module
title: Wiring config
description: circuits.aht* keys, the i2c() factory, provider merge, publish tag.
resource: config/
tags: [config, conjure, catalog]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-15T10:00:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresAHTx0.php
    title: ConjuresAHTx0
  - id: provider
    resource: src/Providers/AHTx0ServiceProvider.php
    title: AHTx0ServiceProvider
---

# Keys

One file per chip, `config/aht10.php`, `aht20.php`, `aht30.php`, each with `default_config` and `configs.i2c`: `driver`, `device`, `slave` (default 0x38), and optionally `boot_now` (default true). They are exactly `i2c()`'s parameters.[^factory]

# Provider

`register()` merges each file under `circuits.<slug>`. `boot()` publishes all three under the `ahtx0-config` tag to `config/circuits/<slug>.php`, and, when `circuit` is bound, catalogs `aht10`, `aht20`, `aht30`.[^provider]

# Factory

`i2c()` resolves `gpio.i2c` from the container, shares a bus the app already connected, or connects it, then builds the transport and the chip.

# Related

* [overview](/overview.md)

[^factory]: ConjuresAHTx0
[^provider]: AHTx0ServiceProvider
