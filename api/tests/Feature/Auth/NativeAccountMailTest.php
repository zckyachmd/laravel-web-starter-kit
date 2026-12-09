<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class NativeAccountMailTest extends TestCase
{
    #[DataProvider('renderersAndLocales')]
    public function test_fortify_notifications_send_localized_html_and_plain_text_with_the_same_action(bool $react, string $locale): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_REACT_WORKSPACE' => $react ? 'true' : 'false',
            'AUTH_EMAIL_VERIFICATION' => 'true', 'AUTH_PASSWORD_RESET' => 'true'];
        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }

        config(['mail.default' => 'array']);
        app()->setLocale($locale);
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $recipient = User::factory()->unverified()->make([
            'id' => 41,
            'uuid' => '01942888-0880-7a46-836d-bb58cdee5fe6',
            'auth_version' => 2,
            'email' => 'native-mail-recipient@example.invalid',
        ]);

        $this->freezeTime(function () use ($recipient, $transport, $locale): void {
            $recipient->notify(new ResetPassword('fixture-reset-link'));
            $recipient->notify(new VerifyEmail);

            $this->assertCount(2, $transport->messages());
            $actions = [
                'reset' => route('password.reset', ['token' => 'fixture-reset-link', 'email' => $recipient->email]),
                'verify' => URL::temporarySignedRoute('verification.verify', now()->addMinutes(config('auth.verification.expire', 60)), [
                    'id' => $recipient->getKey(),
                    'hash' => sha1($recipient->email),
                    'account' => $recipient->uuid,
                    'generation' => $recipient->auth_version,
                ]),
            ];

            foreach (array_keys($actions) as $index => $kind) {
                $message = $transport->messages()[$index]->getOriginalMessage();
                $this->assertInstanceOf(Email::class, $message);
                $this->assertSame($recipient->email, $message->getTo()[0]->getAddress());
                $this->assertSame(__('auth.'.$kind.'_subject', [], $locale), $message->getSubject());
                $this->assertSame('alternative', $message->getBody()->getMediaSubtype());

                $html = (string) $message->getHtmlBody();
                $text = (string) $message->getTextBody();
                $this->assertStringContainsString('lang="'.$locale.'"', $html);
                $this->assertStringContainsString('href="'.$actions[$kind].'"', html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
                $this->assertStringContainsString($actions[$kind], $text);
                $this->assertStringNotContainsString('<script', $html);
                $this->assertStringNotContainsString('<html', $text);
            }
        });
    }

    /** @return list<array{bool, string}> */
    public static function renderersAndLocales(): array
    {
        return [[true, 'en'], [true, 'id'], [false, 'en'], [false, 'id']];
    }
}
