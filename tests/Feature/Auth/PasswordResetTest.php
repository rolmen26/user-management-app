<?php

namespace Tests\Feature\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Feature\ApiTestCase;
use UserManagement\Infrastructure\Http\Controllers\Auth\ForgotPasswordController;
use UserManagement\Infrastructure\Mail\PasswordResetMail;

/**
 * Pruebas de recuperación de contraseña.
 */
class PasswordResetTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_answers_the_same_whether_the_account_exists_or_not(): void
    {
        $user = $this->commonUser();

        $existing = $this->postJson(self::API.'/auth/password/forgot', ['email' => $user->email])->assertAccepted();
        $unknown = $this->postJson(self::API.'/auth/password/forgot', ['email' => 'noexiste@mail.com'])->assertAccepted();

        $this->assertSame($existing->json(), $unknown->json());
        $this->assertSame(ForgotPasswordController::MESSAGE, $existing->json('data.message'));
        Mail::assertSentCount(1);
    }

    public function test_the_token_is_single_use_and_revokes_open_sessions(): void
    {
        $user = $this->commonUser();
        $session = $this->bearer($this->tokenFor($user));
        $token = $this->requestToken($user->email);

        $this->reset($token, 'Nueva#2026')->assertOk();
        $this->reset($token, 'Otra#20266')->assertUnprocessable()->assertJsonPath('error.code', 'INVALID_RESET_TOKEN');

        $this->getJson(self::API.'/me', $session)->assertUnauthorized();
        $this->login($user->username, 'Nueva#2026')->assertOk();
        $this->assertDatabaseMissing('password_reset_tokens', ['token_hash' => $token]);
    }

    public function test_the_token_expires(): void
    {
        $user = $this->commonUser();
        $token = $this->requestToken($user->email);

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinutes(31));

        $this->reset($token, 'Nueva#2026')->assertUnprocessable()->assertJsonPath('error.code', 'INVALID_RESET_TOKEN');
    }

    public function test_only_the_latest_token_is_valid(): void
    {
        $user = $this->commonUser();
        $first = $this->requestToken($user->email);
        $second = $this->requestToken($user->email);

        $this->reset($first, 'Nueva#2026')->assertUnprocessable();
        $this->reset($second, 'Nueva#2026')->assertOk();
    }

    public function test_the_new_password_must_follow_the_policy(): void
    {
        $user = $this->commonUser();
        $token = $this->requestToken($user->email);

        $this->reset($token, 'debil')->assertUnprocessable()->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function requestToken(string $email): string
    {
        $this->postJson(self::API.'/auth/password/forgot', ['email' => $email])->assertAccepted();

        /** @var PasswordResetMail $mail */
        $mail = Mail::sent(PasswordResetMail::class)->last();
        $this->assertNotNull($mail, 'No se envió el correo de recuperación.');

        return substr($mail->resetUrl, strpos($mail->resetUrl, 'token=') + 6);
    }

    private function reset(string $token, string $password): TestResponse
    {
        return $this->postJson(self::API.'/auth/password/reset', [
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
