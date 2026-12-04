<?php

namespace UserManagement\Application\UseCase\AuthenticateSession;

use UserManagement\Application\Config\SecuritySettings;
use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Exception\InvalidSession;
use UserManagement\Domain\Exception\SessionExpired;
use UserManagement\Domain\Exception\SessionRevoked;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Interfaces\TokenGenerator;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Repository\UserRepository;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Domain\Session\UserSession;
use UserManagement\Domain\User\Actor;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Valida el token de acceso y devuelve al usuario autenticado.
 */
final readonly class AuthenticateSessionHandler
{
    public function __construct(
        private SessionRepository $sessions,
        private UserRepository $users,
        private TokenGenerator $tokens,
        private AuthEventRecorder $authEvents,
        private Clock $clock,
        private SecuritySettings $settings,
    ) {}

    /**
     * @throws InvalidSession|SessionExpired|SessionRevoked
     */
    public function __invoke(AuthenticateSessionCommand $command): Actor
    {
        $session = $this->sessions->findByTokenHash($this->tokens->hash($command->token));

        if ($session === null) {
            throw new InvalidSession;
        }

        if (! $session->isOpen()) {
            throw $session->endReason() === SessionEndReason::EXPIRED ? new SessionExpired : new SessionRevoked;
        }

        $now = $this->clock->now();

        if ($session->isExpiredAt($now)) {
            $this->end($session, SessionEndReason::EXPIRED, AuthEventType::SESSION_EXPIRED, $command);

            throw new SessionExpired;
        }

        $user = $this->users->findById($session->userId());

        if ($user === null || ! $user->canAuthenticate()) {
            $this->end($session, SessionEndReason::REVOKED, AuthEventType::SESSION_REVOKED, $command);

            throw new SessionRevoked;
        }

        if ($session->touch($this->settings->sessionLifetime, $now)) {
            $this->sessions->save($session);
        }

        return $user->toActor($session->id());
    }

    private function end(
        UserSession $session,
        SessionEndReason $reason,
        AuthEventType $event,
        AuthenticateSessionCommand $command,
    ): void {
        $session->end($reason, $this->clock->now());
        $this->sessions->save($session);
        $this->authEvents->record($event, $session->userId(), null, true, $command->client);
    }
}
