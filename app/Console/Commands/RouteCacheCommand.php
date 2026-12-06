<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Replaces Laravel's route:cache, which must not be used with this AsgardCMS application.
 *
 * Module frontend routes (Website, Catalog, Eshop, Search, Seo, ...) are only registered when the app does
 * NOT run in the console (`if (app()->runningInConsole() === false)` in their route files). route:cache runs
 * in the console, so the cache would contain no frontend routes and the whole public site would 404/500.
 * (On Laravel 9 route:cache failed on a duplicate route name, so the cache was never written.)
 *
 * `php artisan optimize` calls route:cache too: that step now fails, the other optimizations still run.
 */
class RouteCacheCommand extends Command
{
    protected $signature = 'route:cache';

    protected $description = 'Disabled: caching routes would drop all frontend routes of the AsgardCMS modules';

    public function handle(): int
    {
        $this->components->error('route:cache is disabled for this application: module frontend routes are not '
            . 'registered in the console, so a route cache would break the public site. See ' . self::class . '.');

        return self::FAILURE;
    }
}
