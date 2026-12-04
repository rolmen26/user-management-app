import type { PageMeta } from '../api/types';
import { Button } from './Button';

/**
 * Controles de paginación.
 */
export function Pagination({ meta, onPageChange }: { meta: PageMeta; onPageChange: (page: number) => void }) {
    return (
        <nav aria-label="Paginación" className="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p className="text-sm text-slate-600">
                Página {meta.page} de {meta.last_page} · {meta.total} registros
            </p>
            <div className="flex gap-2">
                <Button variant="secondary" onClick={() => onPageChange(meta.page - 1)} disabled={meta.page <= 1} aria-label="Página anterior">
                    Anterior
                </Button>
                <Button variant="secondary" onClick={() => onPageChange(meta.page + 1)} disabled={meta.page >= meta.last_page} aria-label="Página siguiente">
                    Siguiente
                </Button>
            </div>
        </nav>
    );
}
