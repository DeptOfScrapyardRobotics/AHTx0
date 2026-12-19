<?php

use DeptOfScrapyardRobotics\Sensors\AHTx0\Enums\AHTx0I2CAddress;

/*
| conjure('aht10') builds the sensor from default_config, or the config named.
| Each key is a parameter of AHT10::i2c().
*/
return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => [
            'driver' => 'none',
            'device' => '',
            'slave' => AHTx0I2CAddress::ADR_GROUNDED->value,
        ],
    ],
];
