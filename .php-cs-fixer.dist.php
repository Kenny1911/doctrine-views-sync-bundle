<?php

declare(strict_types=1);

use Kenny1911\ClassVisibilityFixer\ClassVisibilityFixer;
use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

return (new Config())
    ->registerCustomFixers([
        new ClassVisibilityFixer(),
    ])
    ->setFinder(
        Finder::create()
            ->in(__DIR__ . '/src')
            ->in(__DIR__ . '/tests')
            ->append([
                __FILE__,
            ]),
    )
    ->setRules([
        '@PER-CS3x0' => true,
        'yoda_style' => true,
        //'Kenny1911/class_visibility' => true, // PHPStan does not support @psalm-internal annotation
        'numeric_literal_separator' => false,
        'php_unit_data_provider_name' => [
            'prefix' => 'data',
            'suffix' => '',
        ],
        'declare_strict_types' => true,
    ])
    ->setRiskyAllowed(true)
    ->setUnsupportedPhpVersionAllowed(true)
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setCacheFile(__DIR__ . '/var/' . basename(__FILE__) . '.cache');
