<?php

namespace UserManagement\Infrastructure\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use UserManagement\Application\UseCase\AuthenticateSession\AuthenticateSessionCommand;
use UserManagement\Application\UseCase\AuthenticateSession\AuthenticateSessionHandler;
use UserManagement\Domain\Exception\InvalidSession;
use UserManagement\Domain\User\Actor;
use UserManagement\Infrastructure\Http\Support\RequestContext;

/**
 * Autentica la solicitud con el token Bearer.
 */
final readonly class AuthenticateWithSessionToken
{
    public function __construct(
        private AuthenticateSessionHandler $handler,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            throw new InvalidSession;
        }

        $actor = ($this->handler)(new AuthenticateSessionCommand($token, RequestContext::client($request)));
        $request->attributes->set(Actor::class, $actor);

        return $next($request);
    }
}
