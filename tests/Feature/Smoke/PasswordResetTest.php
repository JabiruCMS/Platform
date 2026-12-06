<?php

namespace Tests\Feature\Smoke;

use Cartalyst\Sentinel\Laravel\Facades\Sentinel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\User\Repositories\UserRepository;
use Tests\TestCase;

/**
 * Critical path: a user who forgot the password gets an email with a reset link, sets a new password
 * and can log in with it (Sentinel reminders).
 */
class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'smoke-test-reset@example.com';

    public function test_password_reset_via_email_link(): void
    {
        app(UserRepository::class)->createWithRoles(
            ['email' => self::EMAIL, 'password' => 'old-password-123', 'first_name' => 'Smoke', 'last_name' => 'Reset'],
            [Sentinel::findRoleBySlug('admin')->id],
            true
        );

        $this->get(route('reset'))->assertOk();
        $this->post(route('reset.post'), ['email' => self::EMAIL])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // MAIL_MAILER=array (phpunit.xml): the reset email is really rendered; take the link from it
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages, 'Exactly one reset email should be sent');
        $body = html_entity_decode($messages->first()->getOriginalMessage()->getHtmlBody() ?? $messages->first()->getOriginalMessage()->getTextBody());
        $this->assertSame(1, preg_match('~/auth/reset/(\d+)/([A-Za-z0-9]+)~', $body, $link), 'Reset link not found in the email');
        [, $userId, $code] = $link;

        $this->get(route('reset.complete', [$userId, $code]))->assertOk();
        $this->post(route('reset.complete.post', [$userId, $code]), [
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertNotFalse(Sentinel::stateless(['email' => self::EMAIL, 'password' => 'new-password-456']), 'New password should work');
        $this->assertFalse(Sentinel::stateless(['email' => self::EMAIL, 'password' => 'old-password-123']), 'Old password should not work');
        $this->assertNoErrorsLogged();
    }
}
