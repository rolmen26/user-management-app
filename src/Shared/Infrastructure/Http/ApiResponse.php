<?php

namespace UserManagement\Shared\Infrastructure\Http;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Construye las respuestas JSON de la API.
 */
final class ApiResponse
{
    private const JSON_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function ok(mixed $data, array $meta = [], int $status = Response::HTTP_OK): JsonResponse
    {
        $body = ['data' => $data];

        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return new JsonResponse($body, $status, [], self::JSON_OPTIONS);
    }

    public static function created(mixed $data): JsonResponse
    {
        return self::ok($data, status: Response::HTTP_CREATED);
    }

    public static function accepted(string $message): JsonResponse
    {
        return self::ok(['message' => $message], status: Response::HTTP_ACCEPTED);
    }

    public static function noContent(): JsonResponse
    {
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function error(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($details !== []) {
            $error['details'] = $details;
        }

        return new JsonResponse(['error' => $error], $status, [], self::JSON_OPTIONS);
    }
}
