<?php

namespace UserManagement\Shared\Infrastructure\Http;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use UserManagement\Shared\Domain\Exception\ConflictError;
use UserManagement\Shared\Domain\Exception\DomainError;
use UserManagement\Shared\Domain\Exception\ForbiddenError;
use UserManagement\Shared\Domain\Exception\LockedError;
use UserManagement\Shared\Domain\Exception\NotFoundError;
use UserManagement\Shared\Domain\Exception\UnauthenticatedError;
use UserManagement\Shared\Domain\Exception\ValidationError;

/**
 * Convierte las excepciones en respuestas de error JSON de la API.
 */
final class ApiExceptionRenderer
{
    /**
     * Categoría de error de dominio => código HTTP.
     *
     * @var array<class-string<DomainError>, int>
     */
    private const array DOMAIN_STATUS = [
        ValidationError::class => Response::HTTP_UNPROCESSABLE_ENTITY,
        NotFoundError::class => Response::HTTP_NOT_FOUND,
        ConflictError::class => Response::HTTP_CONFLICT,
        ForbiddenError::class => Response::HTTP_FORBIDDEN,
        UnauthenticatedError::class => Response::HTTP_UNAUTHORIZED,
        LockedError::class => Response::HTTP_LOCKED,
    ];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        return match (true) {
            $e instanceof DomainError => ApiResponse::error(
                $e->errorCode(),
                $e->getMessage(),
                $this->domainStatus($e),
                $e->details(),
            ),
            $e instanceof ValidationException => ApiResponse::error(
                'VALIDATION_ERROR',
                'Los datos enviados no son válidos.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['fields' => $e->errors()],
            ),
            $e instanceof AuthenticationException => ApiResponse::error(
                'UNAUTHENTICATED',
                'Debe iniciar sesión.',
                Response::HTTP_UNAUTHORIZED,
            ),
            $e instanceof AuthorizationException => ApiResponse::error(
                'FORBIDDEN',
                'No tiene permiso para realizar esta acción.',
                Response::HTTP_FORBIDDEN,
            ),
            $e instanceof ThrottleRequestsException => ApiResponse::error(
                'TOO_MANY_REQUESTS',
                'Demasiadas solicitudes. Intente nuevamente en unos minutos.',
                Response::HTTP_TOO_MANY_REQUESTS,
            ),
            $e instanceof NotFoundHttpException => ApiResponse::error(
                'NOT_FOUND',
                'El recurso solicitado no existe.',
                Response::HTTP_NOT_FOUND,
            ),
            $e instanceof HttpExceptionInterface => ApiResponse::error(
                'HTTP_ERROR',
                $e->getMessage() !== '' ? $e->getMessage() : 'Error en la solicitud.',
                $e->getStatusCode(),
            ),
            default => ApiResponse::error(
                'INTERNAL_ERROR',
                'Ocurrió un error inesperado. Intente nuevamente.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ),
        };
    }

    private function domainStatus(DomainError $e): int
    {
        foreach (self::DOMAIN_STATUS as $category => $status) {
            if ($e instanceof $category) {
                return $status;
            }
        }

        return Response::HTTP_BAD_REQUEST;
    }
}
