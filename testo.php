<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\SuiteConfig;

$databaseUrl = \getenv('DATABASE_URL');
if (false === $databaseUrl || '' === $databaseUrl) {
    $databaseUrl = $_ENV['DATABASE_URL'] ?? 'pdo-sqlite://:memory:';
}
$_ENV['DATABASE_URL'] = $databaseUrl;
\putenv('DATABASE_URL=' . $databaseUrl);

return new ApplicationConfig(
    src: ['src'],
    suites: [
        new SuiteConfig(
            name: 'default',
            location: ['tests'],
        ),
    ],
);
