import type { UserStatus } from '../api/types';

const styles: Record<UserStatus, { label: string; className: string }> = {
    ACTIVE: { label: 'Activo', className: 'bg-green-100 text-green-800' },
    INACTIVE: { label: 'Inactivo', className: 'bg-slate-200 text-slate-700' },
    BLOCKED: { label: 'Bloqueado', className: 'bg-red-100 text-red-800' },
};

/**
 * Etiqueta de color con el estado de la cuenta.
 */
export function StatusBadge({ status }: { status: UserStatus }) {
    const { label, className } = styles[status];

    return <span className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${className}`}>{label}</span>;
}

/**
 * Opciones de estado para los filtros.
 */
export const statusOptions = Object.entries(styles).map(([value, { label }]) => ({ value, label }));
