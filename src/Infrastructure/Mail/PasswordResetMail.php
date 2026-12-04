<?php

namespace UserManagement\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo con el enlace de recuperación de contraseña.
 */
final class PasswordResetMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $resetUrl,
        public readonly int $ttlMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Recuperación de contraseña');
    }

    public function content(): Content
    {
        return new Content(view: 'user-management::emails.password-reset');
    }
}
