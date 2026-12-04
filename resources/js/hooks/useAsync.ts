import { useCallback, useEffect, useState } from 'react';
import { ApiError } from '../api/client';

interface AsyncState<T> {
    data: T | null;
    error: ApiError | null;
    loading: boolean;
    reload: () => void;
}

/**
 * Ejecuta una carga asíncrona y expone sus datos, error y estado de carga.
 */
export function useAsync<T>(loader: () => Promise<T>, deps: unknown[]): AsyncState<T> {
    const [data, setData] = useState<T | null>(null);
    const [error, setError] = useState<ApiError | null>(null);
    const [loading, setLoading] = useState(true);
    const [version, setVersion] = useState(0);

    // eslint-disable-next-line react-hooks/exhaustive-deps
    const load = useCallback(loader, deps);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError(null);

        load()
            .then((result) => active && setData(result))
            .catch((err: unknown) => active && setError(err instanceof ApiError ? err : new ApiError(0, 'UNKNOWN', 'Ocurrió un error inesperado.')))
            .finally(() => active && setLoading(false));

        return () => {
            active = false;
        };
    }, [load, version]);

    const reload = useCallback(() => setVersion((v) => v + 1), []);

    return { data, error, loading, reload };
}
