<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\SuiteConfig;

return new ApplicationConfig(
    src: [],
    suites: [
        new SuiteConfig(
            name: 'e2e',
            location: [__DIR__ . '/tests'],
        ),
    ],
);
