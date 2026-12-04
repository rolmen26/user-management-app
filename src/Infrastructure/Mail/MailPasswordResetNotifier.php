<?php

namespace UserManagement\Infrastructure\Mail;

use Illuminate\Contracts\Mail\Mailer;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Throwable;
use UserManagement\Domain\Interfaces\PasswordResetNotifier;
use UserManagement\Domain\ValueObject\EmailAddress;

/**
 * Envía por correo el enlace de recuperación de contraseña.
 */
final readonly class MailPasswordResetNotifier implements PasswordResetNotifier
{
    public function __construct(
        private Mailer $mailer,
        private LoggerInterface $logger,
        private string $frontendUrl,
    ) {}

    public function send(EmailAddress $email, #[SensitiveParameter] string $plainToken, int $ttlMinutes): void
    {
        $url = rtrim($this->frontendUrl, '/').'/reset-password#token='.$plainToken;

        try {
            $this->mailer->to($email->value)->send(new PasswordResetMail($url, $ttlMinutes));
        } catch (Throwable $e) {
            // Nunca se registra el token.
            $this->logger->error('No se pudo enviar el correo de recuperación de contraseña.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
