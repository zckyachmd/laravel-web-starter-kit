<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class VerifyEmailReactTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_EMAIL_VERIFICATION' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_the_notice_keeps_native_actions_and_localized_copy_with_and_without_react(): void
    {
        $this->withoutVite();
        $this->get(route('verification.notice'))->assertRedirectToRoute('login');

        foreach (['en', 'id'] as $locale) {
            $user = User::factory()->unverified()->create();
            $user->preferences()->create(['locale' => $locale]);
            $this->actingAs($user);
            foreach ([false, true] as $enhanced) {
                config(['app.react_workspace' => $enhanced]);
                $notice = $this->get(route('verification.notice'))
                    ->assertOk()
                    ->assertSee('content="noindex, nofollow"', false)
                    ->assertSeeText(__('auth-screens.screens.verify-email.title', [], $locale))
                    ->assertSeeText(__('auth-screens.messages.check_spam', [], $locale))
                    ->assertSee(route('verification.send'))
                    ->assertSee(route('logout'))
                    ->assertSee('name="_token"', false)
                    ->assertDontSeeText(__('auth-screens.messages.verification_sent', [], $locale));
                $hint = __('auth-screens.messages.check_spam', [], $locale);
                $this->assertSame(1, substr_count((string) $notice->getContent(), e($hint)));
                $sent = $this->withSession(['status' => 'verification-link-sent'])->get(route('verification.notice'))
                    ->assertOk()
                    ->assertSeeText(__('auth-screens.messages.verification_sent', [], $locale).' '.$hint);
                $this->assertSame(0, substr_count((string) $sent->getContent(), 'class="ui-alert ui-alert--success"'));
                $this->assertSame(1, substr_count((string) $sent->getContent(), 'class="ui-alert ui-alert--info"'));
                $this->flushSession();

                if ($enhanced) {
                    $notice->assertSee('data-auth-verify-email-fallback', false)->assertSee('data-auth-verify-email-react', false);
                } else {
                    $notice->assertDontSee('data-auth-verify-email-react', false);
                }
            }
        }
    }

    public function test_fortify_owns_resend_feedback_throttling_and_signed_verification(): void
    {
        $this->withoutVite();
        config(['app.react_workspace' => true]);
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirectToRoute('verification.notice')
            ->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('data-auth-verify-email-react', false)
            ->assertSeeText(__('auth-screens.messages.verification_sent'));

        $hash = sha1($user->email);
        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => $hash]))->assertForbidden();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
            'id' => $user->id,
            'hash' => $hash,
            'account' => $user->uuid,
            'generation' => $user->auth_version,
        ]))->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $other = User::factory()->unverified()->create();
        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($other)->from(route('verification.notice'))->post(route('verification.send'))->assertRedirect();
        }
        $this->post(route('verification.send'))->assertTooManyRequests();
        Notification::assertSentToTimes($other, VerifyEmail::class, 6);
    }
}
