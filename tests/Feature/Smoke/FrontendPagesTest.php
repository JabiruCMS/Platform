<?php

namespace Tests\Feature\Smoke;

use Tests\TestCase;

/**
 * Critical path: the public pages the platform itself serves. The homepage and CMS pages come from each
 * project's own Website module (the Page module's frontend routes are disabled), so they are not tested here.
 */
class FrontendPagesTest extends TestCase
{
    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="password"', false);

        $this->assertNoErrorsLogged();
    }

    public function test_password_reset_page_renders(): void
    {
        $this->get(route('reset'))->assertOk();

        $this->assertNoErrorsLogged();
    }

    public function test_unknown_page_is_a_404(): void
    {
        // needs the frontend theme's errors/404 view (app/Exceptions/Handler.php renders it)
        $this->get('/no-such-page-' . uniqid())->assertNotFound();

        $this->assertNoErrorsLogged();
    }
}
