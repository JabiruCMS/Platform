<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\SetRequestForConsole;
use Illuminate\Http\Request;

trait CreatesApplication
{
    /**
     * AsgardCMS decides at boot time - from the current request URL - whether it runs the administration
     * (admin theme, admin sidebar, `asgard.onBackend`). Tests boot the app before any request, so test
     * classes for admin pages set this to true to boot the app as if on an admin URL.
     */
    protected bool $bootInAdministration = false;

    /**
     * With hideDefaultLocaleInURL off (config/laravellocalization.php), every URL starts with the locale
     * (/en/..., /cs/...), and the routes get that prefix at boot from the current request URL
     * (LaravelLocalization::setLocale()). So the app is booted on a URL of this locale (null = app.locale),
     * and a test can only reach the pages of that one locale. API test classes set '' (no locale prefix),
     * like a real API request.
     */
    protected ?string $bootLocale = null;

    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        // tests run on a copy of the dev DB named <DB_DATABASE>_testing (tests/refresh-test-db.sh); set right after
        // the config is loaded, because AsgardCMS reads settings from the DB while booting
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $key = 'database.connections.'.$app['config']->get('database.default').'.database';
            $database = $app['config']->get($key);
            if (!str_ends_with($database, '_testing')) {
                $app['config']->set($key, $database.'_testing');
            }
        });

        $app->afterBootstrapping(SetRequestForConsole::class, function ($app) {
            $locale = $this->bootLocale ?? $app['config']->get('app.locale');
            $url = rtrim(rtrim($app['config']->get('app.url'), '/').'/'.$locale, '/');
            if ($this->bootInAdministration) {
                $url .= '/'.$app['config']->get('asgard.core.core.admin-prefix');
            }
            $app->instance('request', Request::create($url));
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
