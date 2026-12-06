<?php

// Rector config for the PHP / Laravel upgrades of the AsgardCMS modules and JabiruCMS forks.
// Run: ./dcp exec jabirucms-php vendor/bin/rector process --dry-run   (then without --dry-run)
// Each Modules/<Name>, Themes/<Name> and vendor/jabirucms/<fork> is its own git repo: commit per repo.

use Rector\Config\RectorConfig;
use Rector\Php84\Rector\Param\ExplicitNullableParamTypeRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/Modules',
        __DIR__ . '/Themes',
        __DIR__ . '/vendor/jabirucms/stylist/src',
        __DIR__ . '/vendor/jabirucms/laravel-menus/src',
        __DIR__ . '/vendor/jabirucms/laravel-sidebar/src',
    ])
    ->withSkip([
        '*/node_modules/*',
        '*/vendor/*/vendor/*',
        '*/Assets/*',
        '*.blade.php',
    ])
    // Rector would read the minimum PHP (^8.3) from composer.json and skip PHP 8.4 rules; the output of the
    // rule below (?Foo $x = null) is valid on PHP 8.3 as well
    ->withPhpVersion(PhpVersion::PHP_84)
    // PHP 8.4 deprecates implicitly nullable parameters (Foo $x = null -> ?Foo $x = null)
    ->withRules([
        ExplicitNullableParamTypeRector::class,
    ]);
