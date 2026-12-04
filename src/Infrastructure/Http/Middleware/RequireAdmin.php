<?php

namespace UserManagement\Infrastructure\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use UserManagement\Domain\Service\UserAccessPolicy;
use UserManagement\Infrastructure\Http\Support\RequestContext;

/**
 * Permite el acceso solo a administradores.
 */
final readonly class RequireAdmin
{
    public function __construct(
        private UserAccessPolicy $policy,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->policy->ensureIsAdmin(RequestContext::actor($request));

        return $next($request);
    }
}
