import type { ReactNode } from 'react';

type Tone = 'error' | 'success' | 'info' | 'warning';

const tones: Record<Tone, string> = {
    error: 'border-red-200 bg-red-50 text-red-800',
    success: 'border-green-200 bg-green-50 text-green-800',
    info: 'border-blue-200 bg-blue-50 text-blue-800',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
};

/**
 * Mensaje de aviso, éxito o error.
 */
export function Alert({ tone = 'info', children }: { tone?: Tone; children: ReactNode }) {
    // Los errores se anuncian de inmediato a lectores de pantalla.
    return (
        <div role={tone === 'error' ? 'alert' : 'status'} className={`rounded-lg border px-4 py-3 text-sm ${tones[tone]}`}>
            {children}
        </div>
    );
}
