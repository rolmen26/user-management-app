/**
 * Indicador de carga.
 */
export function Spinner({ label = 'Cargando...', fullPage = false }: { label?: string; fullPage?: boolean }) {
    return (
        <div role="status" aria-live="polite" className={`flex items-center justify-center gap-3 text-slate-600 ${fullPage ? 'min-h-screen' : 'py-10'}`}>
            <span className="size-5 animate-spin rounded-full border-2 border-slate-300 border-t-blue-700" aria-hidden="true" />
            <span>{label}</span>
        </div>
    );
}
