<?php

namespace Tests\Feature\Smoke;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mailjet\Response as MailjetResponse;
use Mockery;
use Mockery\MockInterface;
use Modules\Contact\Entities\ContactRequest;
use Modules\Contact\Services\Mailjet\MailjetMailable;
use Modules\Contact\Services\Mailjet\MailjetMailer;
use Modules\Contact\Support\ContactMta;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Critical path: a visitor sends the contact form through Contact's JSON endpoint (stateful-api middleware
 * group); the request is stored and the notification and confirmation emails are built.
 * The platform sends no contact emails by default (Contact's send-*-message config): the test turns on both
 * transports. Mailjet is mocked, SMTP mail stays in memory (MAIL_MAILER=array in phpunit.xml).
 */
class ContactApiTest extends TestCase
{
    use DatabaseTransactions;

    // API routes have no locale prefix
    protected ?string $bootLocale = '';

    private const EMAIL = 'smoke-test-contact@example.com';
    private const ADMIN_EMAIL = 'smoke-test-admin-inbox@example.com';

    /** @var array<int, MailjetMailable> */
    private array $sentMails = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'asgard.contact.config.send-notification-message' => [ContactMta::Smtp, ContactMta::Mailjet],
            'asgard.contact.config.send-confirmation-message' => [ContactMta::Smtp, ContactMta::Mailjet],
        ]);
        DB::table('setting__settings')->updateOrInsert(
            ['name' => 'contact::email-primary'],
            ['plainValue' => self::ADMIN_EMAIL, 'isTranslatable' => 0]
        );

        // Mailjet: still build each mail (exercises the mailable code), but don't call the API
        $this->mock(MailjetMailer::class, function (MockInterface $mock) {
            $mock->shouldReceive('send')->andReturnUsing(function (MailjetMailable $mail) {
                $mail->build();
                $this->sentMails[] = $mail;

                return Mockery::mock(MailjetResponse::class);
            });
        });
    }

    public function test_contact_api_stores_the_request_and_sends_emails(): void
    {
        $this->postJson(route('api.contact.send'), [
            'name' => 'Smoke Test',
            'email' => self::EMAIL,
            'phone' => '+420 777 123 456',
            'message' => 'Smoke test API message',
        ])
            ->assertOk()
            ->assertExactJson(['success' => true]);

        $this->assertSame('Smoke test API message', ContactRequest::where('email', self::EMAIL)->firstOrFail()->message);

        // notification to the site owner and confirmation to the visitor, each through both transports
        $mailjetRecipients = collect($this->sentMails)->flatMap(fn (MailjetMailable $mail) => collect($mail->to)->pluck('address'))->all();
        $this->assertEqualsCanonicalizing([self::ADMIN_EMAIL, self::EMAIL], $mailjetRecipients);
        $smtpRecipients = collect(app('mailer')->getSymfonyTransport()->messages())
            ->flatMap(fn ($message) => array_map(fn ($address) => $address->getAddress(), $message->getOriginalMessage()->getTo()))
            ->all();
        $this->assertEqualsCanonicalizing([self::ADMIN_EMAIL, self::EMAIL], $smtpRecipients);

        $this->assertNoErrorsLogged();
    }

    public function test_invalid_submission_is_rejected(): void
    {
        $this->postJson(route('api.contact.send'), ['name' => '', 'email' => 'not-an-email'])
            ->assertUnprocessable();

        $this->assertSame(0, ContactRequest::where('email', 'not-an-email')->count());
        $this->assertSame([], $this->sentMails);
    }
}
