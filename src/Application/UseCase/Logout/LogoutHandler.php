<?php

namespace UserManagement\Application\UseCase\Logout;

use UserManagement\Domain\Audit\AuthEventType;
use UserManagement\Domain\Interfaces\AuthEventRecorder;
use UserManagement\Domain\Repository\SessionRepository;
use UserManagement\Domain\Session\SessionEndReason;
use UserManagement\Shared\Domain\Interfaces\Clock;

/**
 * Cierra la sesión actual.
 */
final readonly class LogoutHandler
{
    public function __construct(
        private SessionRepository $sessions,
        private AuthEventRecorder $authEvents,
        private Clock $clock,
    ) {}

    public function __invoke(LogoutCommand $command): void
    {
        $session = $command->actor->sessionId !== null
            ? $this->sessions->findById($command->actor->sessionId)
            : null;

        if ($session === null || ! $session->isOpen()) {
            return;
        }

        $session->end(SessionEndReason::LOGOUT, $this->clock->now());
        $this->sessions->save($session);

        $this->authEvents->record(AuthEventType::LOGOUT, $command->actor->userId, null, true, $command->client);
    }
}
