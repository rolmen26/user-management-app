/**
 * Cliente HTTP de la API.
 */

/**
 * Códigos de error que indican que la sesión terminó.
 */
export const SESSION_ENDED_CODES = ['SESSION_EXPIRED', 'SESSION_REVOKED', 'UNAUTHENTICATED'] as const;

/**
 * Error devuelto por la API, con su código y errores por campo.
 */
export class ApiError extends Error {
    constructor(
        public readonly status: number,
        public readonly code: string,
        message: string,
        public readonly fields: Record<string, string[]> = {},
    ) {
        super(message);
    }

    fieldError(field: string): string | undefined {
        return this.fields[field]?.[0];
    }
}

type SessionEndedListener = (code: string) => void;

let token: string | null = null;
let onSessionEnded: SessionEndedListener | null = null;

/**
 * Token actual y aviso de fin de sesión.
 */
export const session = {
    getToken: () => token,
    setToken: (value: string | null) => {
        token = value;
    },
    onEnded: (listener: SessionEndedListener | null) => {
        onSessionEnded = listener;
    },
};

type Method = 'GET' | 'POST' | 'PATCH' | 'DELETE';

interface ErrorBody {
    error?: { code?: string; message?: string; details?: { fields?: Record<string, string[]> } };
}

/**
 * Envía una solicitud a la API y devuelve el JSON o lanza ApiError.
 */
export async function request<T>(method: Method, path: string, body?: unknown): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json' };
    const isForm = body instanceof FormData;

    if (body !== undefined && !isForm) {
        headers['Content-Type'] = 'application/json';
    }

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    let response: Response;

    try {
        response = await fetch(`/api/v1${path}`, {
            method,
            headers,
            body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
        });
    } catch {
        throw new ApiError(0, 'NETWORK_ERROR', 'No se pudo conectar con el servidor. Verifique su conexión.');
    }

    if (response.status === 204) {
        return undefined as T;
    }

    const json: unknown = await response.json().catch(() => ({}));

    if (!response.ok) {
        const error = (json as ErrorBody).error ?? {};
        const apiError = new ApiError(
            response.status,
            error.code ?? 'HTTP_ERROR',
            error.message ?? 'Ocurrió un error inesperado.',
            error.details?.fields ?? {},
        );

        // Avisa a la app que la sesión terminó.
        if (response.status === 401 && token && (SESSION_ENDED_CODES as readonly string[]).includes(apiError.code)) {
            onSessionEnded?.(apiError.code);
        }

        throw apiError;
    }

    return json as T;
}
