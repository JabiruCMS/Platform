<?php

namespace Tests;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** @var array<int, string> error-level log messages written during the test */
    protected array $loggedErrors = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Safety net: tests must never run against the dev (or any non-test) database.
        $database = DB::connection()->getDatabaseName();
        if (!str_ends_with($database, '_testing')) {
            $this->fail("Refusing to run: connected to database '{$database}', expected *_testing (see tests/CreatesApplication.php).");
        }

        // Laravel skips the CSRF check in tests only when runningInConsole() is true, but phpunit.xml sets
        // APP_RUNNING_IN_CONSOLE=(false) so that frontend routes get registered -> disable it explicitly.
        $this->withoutMiddleware(VerifyCsrfToken::class);

        // Much of the app catches exceptions and only logs them (e.g. order submission),
        // so collect logged errors to be able to assert that a flow really succeeded.
        Event::listen(MessageLogged::class, function (MessageLogged $event) {
            if (in_array($event->level, ['error', 'critical', 'alert', 'emergency'], true)) {
                $this->loggedErrors[] = $event->message;
            }
        });
    }

    protected function assertNoErrorsLogged(): void
    {
        $this->assertSame([], $this->loggedErrors, 'Errors were logged during the request');
    }
}
