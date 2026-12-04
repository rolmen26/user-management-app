<?php

namespace UserManagement\Infrastructure\Http\Support;

use Illuminate\Http\Request;
use UserManagement\Domain\Exception\InvalidSession;
use UserManagement\Domain\User\Actor;
use UserManagement\Domain\ValueObject\ClientContext;

/**
 * Obtiene el usuario autenticado y el origen de la solicitud.
 */
final class RequestContext
{
    /**
     * Usuario autenticado de la solicitud.
     *
     * @throws InvalidSession
     */
    public static function actor(Request $request): Actor
    {
        $actor = $request->attributes->get(Actor::class);

        return $actor instanceof Actor ? $actor : throw new InvalidSession;
    }

    public static function client(Request $request): ClientContext
    {
        return new ClientContext($request->ip(), $request->userAgent());
    }
}
